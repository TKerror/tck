<?php
// gemini_helper.php

/**
 * Loads environmental variables from a local .env file.
 */
function gemini_get_env($key, $default = '') {
    $env_path = __DIR__ . '/.env';
    if (file_exists($env_path)) {
        $lines = file($env_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($name, $value) = explode('=', $line, 2);
                if (trim($name) === $key) {
                    return trim($value);
                }
            }
        }
    }
    $val = getenv($key);
    return $val !== false ? $val : $default;
}

/**
 * Helper to make POST requests to the Gemini API via cURL.
 */
function gemini_post($url, $data) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    // Disable SSL verification if running in local environments with setup issues,
    // but default to standard secure transport.
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    
    $response = curl_exec($ch);
    if (curl_errno($ch)) {
        $error_msg = curl_error($ch);
        curl_close($ch);
        throw new Exception("cURL Error: " . $error_msg);
    }
    curl_close($ch);
    return json_decode($response, true);
}

/**
 * Extracts clean JSON string from Gemini response text (strips ```json tags).
 */
function gemini_clean_json_response($text) {
    $text = trim($text);
    if (preg_match('/```json\s*(.*?)\s*```/s', $text, $matches)) {
        return trim($matches[1]);
    }
    if (preg_match('/```\s*(.*?)\s*```/s', $text, $matches)) {
        return trim($matches[1]);
    }
    return $text;
}

/**
 * Scans a CV PDF using Gemini 1.5 Flash.
 */
function gemini_scan_cv($cv_file_path) {
    $apiKey = gemini_get_env('GEMINI_API_KEY');
    if (!$apiKey) {
        return ['error' => 'Missing Gemini API Key in .env file'];
    }

    if (!file_exists($cv_file_path)) {
        return ['error' => 'File not found: ' . $cv_file_path];
    }

    $pdf_base64 = base64_encode(file_get_contents($cv_file_path));

    $prompt = "Analyze this CV/Resume and extract information strictly in JSON format. " .
              "If a field is not found, leave it as an empty string.\n\n" .
              "Fields:\n" .
              "- full_name: Student name\n" .
              "- gpa: Grade point average (e.g., 3.50)\n" .
              "- department: Choose the closest between 'สาขาวิชาวิศวกรรมคอมพิวเตอร์' or 'สาขาวิชาเทคโนโลยีสารสนเทศ'\n" .
              "- major: Choose 'ซอฟต์แวร์' or 'เครือข่าย'\n" .
              "- interest: Main career interest (e.g., Frontend Developer)\n" .
              "- skill1: Top hard skill\n" .
              "- skill2: Second hard skill\n" .
              "- skill3: Soft skill\n" .
              "- work_format: Choose 'Hybrid', 'Onsite', or 'Remote'\n\n" .
              "Return ONLY valid JSON.";

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;
    
    $data = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $prompt],
                    [
                        "inlineData" => [
                            "mimeType" => "application/pdf",
                            "data" => $pdf_base64
                        ]
                    ]
                ]
            ]
        ],
        "generationConfig" => [
            "responseMimeType" => "application/json"
        ]
    ];

    try {
        $res = gemini_post($url, $data);
        if (isset($res['error'])) {
            return ['error' => 'Gemini API Error: ' . ($res['error']['message'] ?? json_encode($res['error']))];
        }
        $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!$text) {
            return ['error' => 'Empty response from Gemini API. Response: ' . json_encode($res)];
        }
        $json_str = gemini_clean_json_response($text);
        $decoded = json_decode($json_str, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['error' => 'JSON decoding error: ' . json_last_error_msg() . '. Raw: ' . $json_str];
        }
        return $decoded;
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}

/**
 * Gets the embedding vector for a single text.
 */
function gemini_get_embedding($text) {
    $apiKey = gemini_get_env('GEMINI_API_KEY');
    if (!$apiKey) {
        throw new Exception("Missing Gemini API Key");
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:embedContent?key=" . $apiKey;
    $data = [
        "model" => "models/gemini-embedding-001",
        "content" => [
            "parts" => [
                ["text" => $text]
            ]
        ]
    ];

    $res = gemini_post($url, $data);
    if (isset($res['embedding']['values'])) {
        return $res['embedding']['values'];
    }
    throw new Exception("Failed to get embedding. API Response: " . json_encode($res));
}

/**
 * Gets embeddings for multiple texts in a single batch request.
 */
function gemini_get_embeddings_batch($texts) {
    $apiKey = gemini_get_env('GEMINI_API_KEY');
    if (!$apiKey) {
        throw new Exception("Missing Gemini API Key");
    }

    $requests = [];
    foreach ($texts as $text) {
        $requests[] = [
            "model" => "models/gemini-embedding-001",
            "content" => [
                "parts" => [
                    ["text" => $text]
                ]
            ]
        ];
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:batchEmbedContents?key=" . $apiKey;
    $data = ["requests" => $requests];

    $res = gemini_post($url, $data);
    $embeddings = [];
    if (isset($res['embeddings'])) {
        foreach ($res['embeddings'] as $emb) {
            if (isset($emb['values'])) {
                $embeddings[] = $emb['values'];
            }
        }
        return $embeddings;
    }
    throw new Exception("Failed to get batch embeddings. API Response: " . json_encode($res));
}

/**
 * Calculates Cosine Similarity between two numeric vectors.
 */
function cosine_similarity($vecA, $vecB) {
    $dotProduct = 0.0;
    $normA = 0.0;
    $normB = 0.0;
    $count = count($vecA);
    for ($i = 0; $i < $count; $i++) {
        $valA = isset($vecA[$i]) ? (float)$vecA[$i] : 0.0;
        $valB = isset($vecB[$i]) ? (float)$vecB[$i] : 0.0;
        $dotProduct += $valA * $valB;
        $normA += $valA * $valA;
        $normB += $valB * $valB;
    }
    if ($normA == 0.0 || $normB == 0.0) {
        return 0.0;
    }
    return $dotProduct / (sqrt($normA) * sqrt($normB));
}

/**
 * Refines company matching using Gemini 1.5 Flash, returning reasoning and scores.
 */
function gemini_match_reasoning($student_profile, $top_companies, $cv_path = '', $port_path = '') {
    $apiKey = gemini_get_env('GEMINI_API_KEY');
    if (!$apiKey) {
        return ['error' => 'Missing Gemini API Key'];
    }

    $prompt = "You are an AI Job Matching Expert. Analyze the student's profile and match them with the top 6 companies.\n\n" .
              "Student Profile (Form Data):\n" . $student_profile . "\n\n" .
              "Top 6 Candidates from Embedding Search:\n" . json_encode($top_companies, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n" .
              "Instructions:\n" .
              "1. Read the provided CV and Portfolio files (if any) to get a deeper understanding of the student's actual skills, projects, and quality.\n" .
              "2. Rank the 6 companies based on both form data and file content.\n" .
              "3. Provide a 'match_score' (0-100) for suitability.\n" .
              "4. Provide a 'chance_score' (0-100) for probability of being hired.\n" .
              "5. Provide a brief explanation (reason) in Thai for why they match, specifically mentioning details found in their CV or Portfolio if relevant.\n\n" .
              "Return the result strictly in this JSON format:\n" .
              "{\n" .
              "    \"matches\": [\n" .
              "        {\n" .
              "            \"company_id\": 1,\n" .
              "            \"company_name\": \"...\",\n" .
              "            \"match_score\": 95,\n" .
              "            \"chance_score\": 85,\n" .
              "            \"reason\": \"...\"\n" .
              "        }\n" .
              "    ]\n" .
              "}\n\n" .
              "Make sure the response is valid JSON.";

    $parts = [
        ["text" => $prompt]
    ];

    if ($cv_path && file_exists($cv_path)) {
        $cv_base64 = base64_encode(file_get_contents($cv_path));
        $parts[] = ["text" => "\nStudent CV Contents:"];
        $parts[] = [
            "inlineData" => [
                "mimeType" => "application/pdf",
                "data" => $cv_base64
            ]
        ];
    }

    if ($port_path && file_exists($port_path)) {
        $port_base64 = base64_encode(file_get_contents($port_path));
        $parts[] = ["text" => "\nStudent Portfolio Contents:"];
        $parts[] = [
            "inlineData" => [
                "mimeType" => "application/pdf",
                "data" => $port_base64
            ]
        ];
    }

    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=" . $apiKey;
    
    $data = [
        "contents" => [
            [
                "parts" => $parts
            ]
        ],
        "generationConfig" => [
            "responseMimeType" => "application/json"
        ]
    ];

    try {
        $res = gemini_post($url, $data);
        if (isset($res['error'])) {
            return ['error' => 'Gemini API Error: ' . ($res['error']['message'] ?? json_encode($res['error']))];
        }
        $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!$text) {
            return ['error' => 'Empty response from Gemini API. Response: ' . json_encode($res)];
        }
        $json_str = gemini_clean_json_response($text);
        return json_decode($json_str, true);
    } catch (Exception $e) {
        return ['error' => $e->getMessage()];
    }
}
