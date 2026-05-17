<?php

namespace App\Services\AI;

class GroqService
{
    private string $apiKey;
    private string $baseUrl;
    private string $model;

    public function __construct()
    {
        $this->apiKey  = env('GROQ_API_KEY', '');
        $this->baseUrl = env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1');
        $this->model   = env('GROQ_MODEL', 'llama-3.3-70b-versatile');

        if (empty($this->apiKey)) {
            throw new \RuntimeException('GROQ_API_KEY non définie dans .env');
        }
    }

    // ─── Chat principal ────────────────────────────────────────────────────────

    public function chat(array $messages, int $maxTokens = 1000, float $temperature = 0.7): string
    {
        $response = $this->call('/chat/completions', [
            'model'       => $this->model,
            'messages'    => $messages,
            'max_tokens'  => $maxTokens,
            'temperature' => $temperature,
        ]);

        return $response['choices'][0]['message']['content'] ?? '';
    }

    // ─── Génération contenu de cours ───────────────────────────────────────────

    public function generateCourseContent(string $title, string $code): array
    {
        $prompt = <<<EOT
Tu es un expert pédagogique universitaire francophone.
Génère un contenu structuré pour ce cours :
- Titre : $title
- Code : $code

Réponds UNIQUEMENT en JSON valide avec cette structure exacte :
{
  "description": "Description en 2-3 phrases",
  "objectives": ["Objectif 1", "Objectif 2", "Objectif 3", "Objectif 4"],
  "syllabus": ["Chapitre 1 : ...", "Chapitre 2 : ...", "Chapitre 3 : ...", "Chapitre 4 : ...", "Chapitre 5 : ..."]
}
EOT;

        $text = $this->chat([
            ['role' => 'system', 'content' => 'Tu es un assistant pédagogique. Réponds uniquement en JSON valide, sans texte avant ou après.'],
            ['role' => 'user',   'content' => $prompt],
        ], 800);

        return $this->parseJson($text, [
            'description' => 'Description non disponible.',
            'objectives'  => [],
            'syllabus'    => [],
        ]);
    }

    // ─── Génération de quiz ────────────────────────────────────────────────────

    public function generateQuiz(string $courseTitle, string $courseContent, int $numQuestions = 5): array
    {
        $content = $courseContent ?: "Cours universitaire : $courseTitle";

        $prompt = <<<EOT
Tu es un professeur expert. Génère un QCM de $numQuestions questions pour ce cours :
Titre : $courseTitle
Contenu : $content

Réponds UNIQUEMENT en JSON valide, tableau de questions :
[
  {
    "question": "Question ici ?",
    "options": ["Option A", "Option B", "Option C", "Option D"],
    "correct": "a",
    "explanation": "Explication courte"
  }
]
La clé "correct" doit être "a", "b", "c" ou "d".
EOT;

        $text = $this->chat([
            ['role' => 'system', 'content' => 'Tu génères des QCM pédagogiques. Réponds uniquement en JSON valide.'],
            ['role' => 'user',   'content' => $prompt],
        ], 1500);

        $data = $this->parseJsonArray($text);

        // Valider chaque question
        return array_filter($data, function ($q) {
            return isset($q['question'], $q['options'], $q['correct'])
                && is_array($q['options'])
                && count($q['options']) >= 4
                && in_array($q['correct'], ['a','b','c','d']);
        });
    }

    // ─── Assistant contextuel ─────────────────────────────────────────────────

    public function assistantChat(array $history, string $userMessage, string $role = 'student'): string
    {
        $systemPrompts = [
            'student'   => 'Tu es un assistant pédagogique bienveillant pour un étudiant universitaire africain francophone. Tu aides avec les cours, les révisions et les questions académiques. Sois encourageant et pédagogue.',
            'professor' => 'Tu es un assistant pour un professeur universitaire. Tu aides à créer des contenus pédagogiques, des exercices, des évaluations et des plans de cours.',
            'admin'     => 'Tu es un assistant administratif pour la gestion d\'un établissement universitaire. Tu aides avec les rapports, les statistiques et les décisions administratives.',
        ];

        $system = $systemPrompts[$role] ?? $systemPrompts['student'];

        $messages = [['role' => 'system', 'content' => $system]];

        // Ajouter l'historique (max 10 derniers messages pour économiser les tokens)
        foreach (array_slice($history, -10) as $msg) {
            $messages[] = [
                'role'    => $msg['role'] === 'user' ? 'user' : 'assistant',
                'content' => $msg['content'],
            ];
        }

        $messages[] = ['role' => 'user', 'content' => $userMessage];

        return $this->chat($messages, 800, 0.8);
    }

    // ─── Analyse des performances ─────────────────────────────────────────────

    public function analyzePerformance(array $studentData): string
    {
        $avg     = $studentData['avg_grade'] ?? 0;
        $courses = $studentData['courses']   ?? [];
        $streak  = $studentData['streak']    ?? 0;
        $name    = $studentData['name']      ?? 'l\'étudiant';

        $courseSummary = '';
        foreach (array_slice($courses, 0, 5) as $c) {
            $courseSummary .= "- {$c['code']}: {$c['average_score']}/20\n";
        }

        $prompt = <<<EOT
Analyse les performances de $name (moyenne: $avg/20, streak: $streak jours) :
$courseSummary

Fournis en 3-4 phrases :
1. Une évaluation encourageante de sa situation
2. Ses points forts
3. Les axes d'amélioration
4. Un conseil concret et motivant

Sois bienveillant et constructif.
EOT;

        return $this->chat([
            ['role' => 'system', 'content' => 'Tu es un conseiller pédagogique bienveillant.'],
            ['role' => 'user',   'content' => $prompt],
        ], 400, 0.7);
    }

    // ─── Détection étudiants en difficulté ────────────────────────────────────

    public function detectAtRisk(float $avg, int $absences, int $failedCourses): array
    {
        $riskLevel = 'low';
        $reasons   = [];
        $advice    = [];

        if ($avg < 8) {
            $riskLevel = 'critical';
            $reasons[] = 'Moyenne très faible (< 8/20)';
            $advice[]  = 'Rencontre urgente avec le directeur des études recommandée';
        } elseif ($avg < 10) {
            $riskLevel = 'high';
            $reasons[] = 'Moyenne insuffisante (< 10/20)';
            $advice[]  = 'Tutorat individuel conseillé';
        } elseif ($avg < 12) {
            $riskLevel = 'medium';
            $reasons[] = 'Moyenne limite';
        }

        if ($absences > 10) {
            $riskLevel = $riskLevel === 'low' ? 'medium' : 'critical';
            $reasons[] = "Trop d'absences ($absences)";
            $advice[]  = 'Convocation pour entretien obligatoire';
        } elseif ($absences > 5) {
            $reasons[] = "Absences répétées ($absences)";
            $advice[]  = 'Surveillance accrue des présences';
        }

        if ($failedCourses > 3) {
            $riskLevel = 'critical';
            $reasons[] = "$failedCourses cours en échec";
            $advice[]  = 'Révision du parcours académique nécessaire';
        }

        return [
            'risk_level' => $riskLevel,
            'reasons'    => $reasons,
            'advice'     => $advice,
            'alert'      => in_array($riskLevel, ['high', 'critical']),
        ];
    }

    // ─── Résumé automatique de cours ──────────────────────────────────────────

    public function summarizeCourse(string $title, string $content): string
    {
        if (empty(trim($content))) {
            return "Aucun contenu disponible pour ce cours.";
        }

        return $this->chat([
            ['role' => 'system', 'content' => 'Tu résumes des contenus de cours universitaires de façon claire et concise pour des étudiants francophones.'],
            ['role' => 'user',   'content' => "Résume ce cours en 5 points clés max :\nTitre : $title\n\n$content"],
        ], 500, 0.5);
    }

    // ─── Appel HTTP ───────────────────────────────────────────────────────────

    private function call(string $endpoint, array $data): array
    {
        $url = rtrim($this->baseUrl, '/') . $endpoint;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($data),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \RuntimeException("cURL error: $error");
        }

        $decoded = json_decode($response, true);

        if ($httpCode !== 200) {
            $msg = $decoded['error']['message'] ?? "HTTP $httpCode";
            throw new \RuntimeException("Groq API error: $msg");
        }

        return $decoded;
    }

    // ─── Parseurs JSON ────────────────────────────────────────────────────────

    private function parseJson(string $text, array $default = []): array
    {
        // Extraire le JSON entre { et }
        $start = strpos($text, '{');
        $end   = strrpos($text, '}');

        if ($start === false || $end === false) {
            return $default;
        }

        $json = substr($text, $start, $end - $start + 1);
        $data = json_decode($json, true);

        return (json_last_error() === JSON_ERROR_NONE && is_array($data))
            ? $data
            : $default;
    }

    private function parseJsonArray(string $text): array
    {
        // Extraire le JSON entre [ et ]
        $start = strpos($text, '[');
        $end   = strrpos($text, ']');

        if ($start === false || $end === false) {
            return [];
        }

        $json = substr($text, $start, $end - $start + 1);
        $data = json_decode($json, true);

        return (json_last_error() === JSON_ERROR_NONE && is_array($data))
            ? $data
            : [];
    }
}
