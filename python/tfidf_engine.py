# -*- coding: utf-8 -*-
"""
AUDIORA — Moteur TF-IDF pour recherche Deezer
=============================================
Flux :
  PHP  →  JSON tracks Deezer (stdin)  →  Python calcule TF-IDF  →  JSON scoré (stdout)  →  PHP affiche

Usage :
  echo '[{"id":1,"title":"rock","artist":"Queen"}]' | python tfidf_engine.py "rock"
  ou
  python tfidf_engine.py "rock" < tracks.json

Architecture choisie :
  - Python ne touche PAS la base de données (pas de mysql-connector)
  - PHP appelle Deezer, passe les tracks en stdin
  - Python score et retourne JSON trié par pertinence TF-IDF
"""

import sys
import re
import math
import json
import warnings
import logging

from collections import Counter
from datetime import date, datetime

warnings.filterwarnings('ignore')
logging.disable(logging.CRITICAL)


# ─── Encodeur JSON pour les dates ──────────────────────────────────────────────
class DateTimeEncoder(json.JSONEncoder):
    def default(self, o):
        if isinstance(o, (date, datetime)):
            return o.isoformat()
        return super().default(o)


# ─── Moteur TF-IDF ─────────────────────────────────────────────────────────────
class AudioraTFIDF:

    def __init__(self):
        # Stopwords FR + EN inutiles pour la recherche musicale
        self.stopwords = {
            'the','a','an','and','or','but','in','on','at','to','for','of',
            'with','by','is','are','was','were','be','been','has','have','had',
            'that','this','it','its','my','me','you','he','she','we','they',
            'le','la','les','un','une','des','du','de','et','ou','mais','je',
            'tu','il','elle','nous','vous','ils','en','au','sur','par','pour',
            'dans','que','qui','ce','se','sa','son','mes','ses'
        }

    # ── Nettoyage du texte ──────────────────────────────────────────────────
    def preprocess(self, text):
        """Lowercase → supprime ponctuation → tokenise → retire stopwords"""
        if not text:
            return []
        text = str(text).lower()
        text = re.sub(r'[^a-zA-ZÀ-ÿ\s]', '', text)
        tokens = text.split()
        return [t for t in tokens if t not in self.stopwords and len(t) > 1]

    # ── TF : fréquence normalisée ───────────────────────────────────────────
    def compute_tf(self, tokens):
        tf = Counter(tokens)
        total = len(tokens)
        if total > 0:
            for t in tf:
                tf[t] = tf[t] / total
        return tf

    # ── IDF : rareté dans la collection ────────────────────────────────────
    def compute_idf(self, all_tokens_list):
        N = len(all_tokens_list)
        doc_freq = Counter()
        for tokens in all_tokens_list:
            for term in set(tokens):
                doc_freq[term] += 1
        idf = {}
        for term, df in doc_freq.items():
            idf[term] = math.log(N / (df + 1)) + 1  # smoothing
        return idf

    # ── Score principal ─────────────────────────────────────────────────────
    def score(self, query, tracks):
        """
        Reçoit :
          query  : str — la requête utilisateur ex: "daft punk"
          tracks : list — tracks Deezer [{"id", "title", "artist", "album", ...}]

        Retourne :
          list triée par score TF-IDF décroissant
        """
        if not tracks:
            return []

        # Requête vide / que des stopwords
        query_tokens = self.preprocess(query)
        if not query_tokens:
            return tracks   # retourne l'ordre Deezer par défaut

        # Construire les tokens de chaque track
        # On utilise titre + artiste + album pour le corpus TF-IDF
        # mais avec des boosts différents pour la pertinence
        all_tokens     = []
        titre_sets     = []
        artiste_sets   = []

        for track in tracks:
            # Deezer retourne "title" et "artist.name" (ou "artist" selon DeezerService)
            titre   = track.get('title',  track.get('titre',   ''))
            artiste = track.get('artist', track.get('artiste', ''))
            # artist peut être un dict {"name": "..."} ou une string
            if isinstance(artiste, dict):
                artiste = artiste.get('name', '')
            album = track.get('album', {})
            if isinstance(album, dict):
                album = album.get('title', '')

            full_text = f"{titre} {artiste} {album}"
            tok_full    = self.preprocess(full_text)
            tok_titre   = set(self.preprocess(titre))
            tok_artiste = set(self.preprocess(str(artiste)))

            all_tokens.append(tok_full)
            titre_sets.append(tok_titre)
            artiste_sets.append(tok_artiste)

        # Calcul IDF global sur tous les tracks retournés par Deezer
        idf = self.compute_idf(all_tokens)

        # Score TF-IDF par track avec boosts
        scored = []
        for idx, tok in enumerate(all_tokens):
            tf    = self.compute_tf(tok)
            score = 0.0

            for term in query_tokens:
                if term in tf and term in idf:
                    tfidf = tf[term] * idf[term]

                    # Boost titre   ×3 — champ le plus important
                    # Boost artiste ×2 — très recherché
                    # Album         ×1 — poids normal
                    if term in titre_sets[idx]:
                        tfidf *= 3.0
                    elif term in artiste_sets[idx]:
                        tfidf *= 2.0

                    score += tfidf

            track_scored = dict(tracks[idx])   # copie du track Deezer original
            track_scored['tfidf_score'] = round(score, 4)
            scored.append(track_scored)

        # Trier par score TF-IDF décroissant
        # Tracks avec score 0 gardent l'ordre Deezer (pertinence API)
        scored.sort(key=lambda x: x['tfidf_score'], reverse=True)
        return scored


# ─── Point d'entrée ────────────────────────────────────────────────────────────
if __name__ == "__main__":

    if len(sys.argv) > 1 and sys.argv[1] in ['--help', '-h']:
        sys.stderr.write("AUDIORA TF-IDF Engine\n")
        sys.stderr.write("Usage: echo '<json_tracks>' | python tfidf_engine.py '<query>'\n")
        sys.stderr.write("Ou   : python tfidf_engine.py '<query>' < tracks.json\n")
        sys.exit(0)

    # Requête obligatoire en argument
    if len(sys.argv) < 2:
        print(json.dumps({
            "error":   "Requête manquante.",
            "usage":   "python tfidf_engine.py '<query>'",
            "results": []
        }))
        sys.exit(1)

    query = sys.argv[1]

    # Tracks Deezer reçus depuis stdin (envoyés par PHP)
    try:
        raw_input = sys.stdin.read().strip()
        if not raw_input:
            raise ValueError("Aucune donnée reçue sur stdin")
        tracks = json.loads(raw_input)
    except Exception as e:
        print(json.dumps({
            "error":   f"Données stdin invalides : {str(e)}",
            "query":   query,
            "results": []
        }))
        sys.exit(1)

    # Calcul TF-IDF
    engine  = AudioraTFIDF()
    results = engine.score(query, tracks)

    print(json.dumps({
        "query":         query,
        "results":       results,
        "total_matches": len(results)
    }, cls=DateTimeEncoder, ensure_ascii=False))

