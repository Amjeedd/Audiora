<?php

class DeezerService {

    public static function search($query, $index = 0) {

        $url = "https://api.deezer.com/search?q=" 
             . urlencode($query) 
             . "&index=" . $index;

        $response = file_get_contents($url);
        $data = json_decode($response, true);

        return $data['data'] ?? [];
    }
}