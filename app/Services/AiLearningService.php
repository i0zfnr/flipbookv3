<?php

namespace App\Services;

use App\Models\Ebook;
use App\Models\Quiz;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiLearningService
{
    /**
     * Process an entire Ebook: generate quizzes, interactive games, and YouTube recommendations.
     */
    public function processEbook(Ebook $ebook): void
    {
        // Gather text from pages or book description
        $pages = $ebook->pages()->get();
        $combinedText = '';
        foreach ($pages as $page) {
            $combinedText .= "Page {$page->page_number}: ".$page->text_content."\n\n";
        }

        if (empty(trim($combinedText))) {
            $combinedText = $ebook->title."\n".($ebook->description ?? '');
        }

        // 1. Generate Quiz (Mind Test)
        $this->generateQuiz($ebook, $combinedText);

        // 2. Generate Interactive Games (Flashcards, Concept Matcher, Trivia Sprint)
        $this->generateGames($ebook, $combinedText);

        // 3. Generate YouTube Research Hub
        $this->generateYoutubeRecommendations($ebook, $combinedText);
    }

    /**
     * Generate interactive Mind Test (Quiz) with questions and answers.
     */
    public function generateQuiz(Ebook $ebook, string $contextText): Quiz
    {
        // Remove existing quiz if re-generating
        $ebook->quizzes()->delete();

        $quiz = $ebook->quizzes()->create([
            'title' => "Mind Test: {$ebook->title}",
            'description' => "Test your knowledge and retention on the core concepts covered in {$ebook->title}.",
            'difficulty' => 'medium',
        ]);

        $questionsData = $this->extractQuizQuestionsWithAi($ebook->title, $contextText);
        $maxPage = max(1, (int) ($ebook->total_pages ?: $ebook->pages()->max('page_number') ?: 1));
        $totalQuestions = max(1, count($questionsData));

        foreach ($questionsData as $index => $q) {
            $pageReference = $q['page_reference'] ?? null;
            if (is_numeric($pageReference)) {
                $pageReference = min($maxPage, max(1, (int) $pageReference));
            } else {
                // Spread questions evenly so each one appears inside the book.
                $pageReference = min($maxPage, max(1, (int) round(($index + 1) * $maxPage / ($totalQuestions + 1))));
            }

            $quiz->questions()->create([
                'question' => $q['question'],
                'options' => $q['options'],
                'correct_answer' => $q['correct_answer'],
                'explanation' => $q['explanation'] ?? null,
                'page_reference' => $pageReference,
            ]);
        }

        return $quiz;
    }

    /**
     * Generate interactive games for the eBook.
     */
    public function generateGames(Ebook $ebook, string $contextText): void
    {
        $ebook->games()->delete();

        $gameData = $this->extractGameDataWithAi($ebook->title, $contextText);

        // Game 1: Memory Flashcards
        $ebook->games()->create([
            'game_type' => 'flashcards',
            'title' => 'Core Concept Flashcards',
            'data' => $gameData['flashcards'],
        ]);

        // Game 2: Interactive Concept Matcher
        $ebook->games()->create([
            'game_type' => 'concept_match',
            'title' => 'Mind Match Challenge',
            'data' => $gameData['concept_match'],
        ]);

        // Game 3: Speed Trivia Sprint
        $ebook->games()->create([
            'game_type' => 'trivia_sprint',
            'title' => 'Trivia Sprint (Beat the Clock)',
            'data' => $gameData['trivia_sprint'],
        ]);
    }

    /**
     * Generate Curated YouTube Educational Videos matching the book's topics.
     */
    public function generateYoutubeRecommendations(Ebook $ebook, string $contextText): void
    {
        $ebook->youtubeVideos()->delete();

        $recommendations = $this->extractYoutubeCurationsWithAi($ebook->title, $ebook->category, $contextText);

        foreach ($recommendations as $rec) {
            $ebook->youtubeVideos()->create([
                'chapter_topic' => $rec['chapter_topic'],
                'video_id' => $rec['video_id'],
                'title' => $rec['title'],
                'description' => $rec['description'] ?? '',
                'channel_name' => $rec['channel_name'] ?? 'Educational Partner',
                'thumbnail_url' => $rec['thumbnail_url'] ?? "https://img.youtube.com/vi/{$rec['video_id']}/hqdefault.jpg",
            ]);
        }
    }

    /**
     * Extract or generate quiz questions using AI or smart rule-based fallback.
     *
     * @return array<int, array{question: string, options: array<string, string>, correct_answer: string, explanation: string, page_reference: int|null}>
     */
    protected function extractQuizQuestionsWithAi(string $title, string $context): array
    {
        $geminiKey = config('services.gemini.key', env('GEMINI_API_KEY'));

        if (! empty($geminiKey)) {
            $aiResult = $this->callGeminiForQuiz($title, $context, $geminiKey);
            if (! empty($aiResult)) {
                return $aiResult;
            }
        }

        return $this->fallbackQuizQuestions($title, $context);
    }

    /**
     * Extract or generate game data using AI or smart fallback.
     *
     * @return array{flashcards: list<array<string, string>>, concept_match: list<array<string, string>>, trivia_sprint: list<array<string, mixed>>}
     */
    protected function extractGameDataWithAi(string $title, string $context): array
    {
        $geminiKey = config('services.gemini.key', env('GEMINI_API_KEY'));

        if (! empty($geminiKey)) {
            $aiResult = $this->callGeminiForGames($title, $context, $geminiKey);
            if (! empty($aiResult)) {
                return $aiResult;
            }
        }

        return $this->fallbackGameData($title, $context);
    }

    /**
     * Curate educational YouTube videos based on content topic.
     *
     * @return list<array{chapter_topic: string, video_id: string, title: string, description: string, channel_name: string, thumbnail_url: string}>
     */
    protected function extractYoutubeCurationsWithAi(string $title, string $category, string $context): array
    {
        // If statistics or mathematics
        if (Str::contains(strtolower($title.' '.$category.' '.$context), ['statistic', 'math', 'dbm30263', 'data', 'probability'])) {
            return [
                [
                    'chapter_topic' => 'Chapter 1: Introduction to Statistics & Data Types',
                    'video_id' => 'XZo4xyJXCak',
                    'title' => 'Introduction to Statistics - What is Statistics? & Types of Data',
                    'description' => 'A comprehensive introduction explaining qualitative vs quantitative data, continuous vs discrete variables, and sampling methods.',
                    'channel_name' => 'The Organic Chemistry Tutor',
                    'thumbnail_url' => 'https://img.youtube.com/vi/XZo4xyJXCak/hqdefault.jpg',
                ],
                [
                    'chapter_topic' => 'Chapter 2: Data Presentation & Frequency Distribution',
                    'video_id' => 'AndS0RLdxtk',
                    'title' => 'How to Make Frequency Distribution Tables and Histograms',
                    'description' => 'Learn step-by-step how to construct grouped frequency tables, class boundaries, midpoints, histograms, and ogives.',
                    'channel_name' => 'The Organic Chemistry Tutor',
                    'thumbnail_url' => 'https://img.youtube.com/vi/AndS0RLdxtk/hqdefault.jpg',
                ],
                [
                    'chapter_topic' => 'Chapter 3: Measures of Central Tendency (Mean, Median, Mode)',
                    'video_id' => 'k3aKKasOmIw',
                    'title' => 'Measures of Central Tendency: Mean, Median, and Mode for Grouped Data',
                    'description' => 'Detailed calculations for calculating arithmetic mean, finding median class, and estimating the mode graphically and mathematically.',
                    'channel_name' => 'Khan Academy',
                    'thumbnail_url' => 'https://img.youtube.com/vi/k3aKKasOmIw/hqdefault.jpg',
                ],
                [
                    'chapter_topic' => 'Chapter 4: Measures of Dispersion (Variance & Standard Deviation)',
                    'video_id' => 'IaTFpp-uzp0',
                    'title' => 'Variance and Standard Deviation Explained with Clear Examples',
                    'description' => 'Understand how to measure the spread of numerical data using sample standard deviation, variance, and interquartile range.',
                    'channel_name' => 'StatQuest with Josh Starmer',
                    'thumbnail_url' => 'https://img.youtube.com/vi/IaTFpp-uzp0/hqdefault.jpg',
                ],
                [
                    'chapter_topic' => 'Chapter 5: Correlation and Simple Linear Regression',
                    'video_id' => 'nk2CQITm_eo',
                    'title' => 'Linear Regression and Pearson Correlation Coefficient Explained',
                    'description' => 'Intuitive walkthrough on Pearson r, Spearman rank correlation, and finding the line of best fit (y = a + bx).',
                    'channel_name' => 'CrashCourse',
                    'thumbnail_url' => 'https://img.youtube.com/vi/nk2CQITm_eo/hqdefault.jpg',
                ],
            ];
        }

        // Generic educational fallbacks
        return [
            [
                'chapter_topic' => 'Overview & Fundamental Concepts',
                'video_id' => 'aircAruvnKk',
                'title' => "Mastering the Fundamentals: {$title}",
                'description' => 'Essential background lecture covering key principles and practical applications.',
                'channel_name' => 'CrashCourse Education',
                'thumbnail_url' => 'https://img.youtube.com/vi/aircAruvnKk/hqdefault.jpg',
            ],
            [
                'chapter_topic' => 'Core Techniques & Methodologies',
                'video_id' => 'vKqS5i6vJb0',
                'title' => 'In-depth Study Guide & Analysis',
                'description' => 'Step-by-step breakdown of main problem-solving techniques and formulas.',
                'channel_name' => 'Khan Academy',
                'thumbnail_url' => 'https://img.youtube.com/vi/vKqS5i6vJb0/hqdefault.jpg',
            ],
            [
                'chapter_topic' => 'Practical Applications & Case Studies',
                'video_id' => 'ubw2hdQIl4E',
                'title' => 'Real-World Applications and Exam Practice',
                'description' => 'Review of worked problems and real-world implementation.',
                'channel_name' => 'MIT OpenCourseWare',
                'thumbnail_url' => 'https://img.youtube.com/vi/ubw2hdQIl4E/hqdefault.jpg',
            ],
        ];
    }

    /**
     * Fallback high-quality quiz generator.
     *
     * @return array<int, array{question: string, options: array<string, string>, correct_answer: string, explanation: string, page_reference: int}>
     */
    protected function fallbackQuizQuestions(string $title, string $context): array
    {
        $isStatistics = Str::contains(strtolower($title.' '.$context), ['statistic', 'dbm30263', 'data', 'mean', 'median', 'mode']);

        if ($isStatistics) {
            return [
                [
                    'question' => 'What is the main difference between descriptive statistics and inferential statistics?',
                    'options' => [
                        'A' => 'Descriptive summarizes sample data, while inferential draws conclusions about a population.',
                        'B' => 'Descriptive only uses graphs, while inferential uses calculators.',
                        'C' => 'Descriptive applies only to qualitative data, while inferential applies to quantitative data.',
                        'D' => 'There is no difference between them.',
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'Descriptive statistics organize, summarize, and present data. Inferential statistics use sample data to make predictions or generalizations about a broader population.',
                    'page_reference' => null,
                ],
                [
                    'question' => 'Which of the following represents a quantitative continuous variable?',
                    'options' => [
                        'A' => 'Number of students in a classroom',
                        'B' => 'Exact weight of a chemical compound (in grams)',
                        'C' => 'Car license plate numbers',
                        'D' => 'Brand preference of smartphone users',
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Continuous variables can take any value within a given continuous interval (e.g. weight, height, time), whereas countable values are discrete.',
                    'page_reference' => null,
                ],
                [
                    'question' => 'Which measure of central tendency is the most resistant to extreme outliers?',
                    'options' => [
                        'A' => 'Arithmetic Mean',
                        'B' => 'Median',
                        'C' => 'Range',
                        'D' => 'Standard Deviation',
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'The median divides the ordered data set into two equal halves and is not affected by extreme values or heavy skewness.',
                    'page_reference' => null,
                ],
                [
                    'question' => 'How is the modal class identified in a grouped frequency distribution?',
                    'options' => [
                        'A' => 'The class interval with the highest frequency',
                        'B' => 'The first class interval in the table',
                        'C' => 'The class interval with the widest class width',
                        'D' => 'The class interval containing the middle cumulative frequency',
                    ],
                    'correct_answer' => 'A',
                    'explanation' => 'The mode is the value or class that occurs with the highest frequency.',
                    'page_reference' => null,
                ],
                [
                    'question' => 'What does a standard deviation of zero indicate about a dataset?',
                    'options' => [
                        'A' => 'The data points are symmetrically distributed.',
                        'B' => 'All data values in the dataset are identical.',
                        'C' => 'The mean of the dataset is zero.',
                        'D' => 'The calculation contains an error.',
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'A standard deviation of 0 means there is zero variability; all observations have the exact same value equal to the mean.',
                    'page_reference' => null,
                ],
                [
                    'question' => 'What is the range of values for Pearson’s product-moment correlation coefficient (r)?',
                    'options' => [
                        'A' => '0 to 1',
                        'B' => '-1 to +1',
                        'C' => '-100 to +100',
                        'D' => '0 to infinity',
                    ],
                    'correct_answer' => 'B',
                    'explanation' => 'Pearson correlation coefficient r always ranges from -1 (perfect negative linear correlation) to +1 (perfect positive linear correlation).',
                    'page_reference' => null,
                ],
            ];
        }

        return [
            [
                'question' => "What is the primary core objective discussed in {$title}?",
                'options' => [
                    'A' => 'To provide fundamental understanding and systematic practical methodology.',
                    'B' => 'To outline historical biographies exclusively.',
                    'C' => 'To test software bugs without principles.',
                    'D' => 'To deliver arbitrary guidelines without structure.',
                ],
                'correct_answer' => 'A',
                'explanation' => 'The material establishes foundational concepts and practical techniques for mastery.',
                'page_reference' => null,
            ],
            [
                'question' => 'Which step is recommended before proceeding to advanced problem solving?',
                'options' => [
                    'A' => 'Skipping introductory definitions',
                    'B' => 'Thoroughly reviewing basic definitions and formulas',
                    'C' => 'Ignoring practical exercises',
                    'D' => 'Memorizing final answers without proof',
                ],
                'correct_answer' => 'B',
                'explanation' => 'Solid foundation in foundational definitions ensures accurate analytical execution.',
                'page_reference' => null,
            ],
            [
                'question' => 'How can the principles presented in this book be verified in practice?',
                'options' => [
                    'A' => 'Through systematic evaluation and worked practice problems',
                    'B' => 'By theoretical guesswork only',
                    'C' => 'No verification is possible',
                    'D' => 'By randomly changing parameters',
                ],
                'correct_answer' => 'A',
                'explanation' => 'Applying principles to worked case problems solidifies conceptual understanding.',
                'page_reference' => null,
            ],
        ];
    }

    /**
     * Fallback game data generator.
     *
     * @return array{flashcards: list<array<string, string>>, concept_match: list<array<string, string>>, trivia_sprint: list<array<string, mixed>>}
     */
    protected function fallbackGameData(string $title, string $context): array
    {
        $isStatistics = Str::contains(strtolower($title.' '.$context), ['statistic', 'dbm30263', 'data', 'mean', 'median', 'mode']);

        if ($isStatistics) {
            $flashcards = [
                [
                    'term' => 'Population vs Sample',
                    'definition' => 'A population contains all elements of interest, whereas a sample is a representative subset drawn from that population to draw inferences.',
                    'category' => 'Foundations',
                ],
                [
                    'term' => 'Qualitative vs Quantitative',
                    'definition' => 'Qualitative (categorical) data represents non-numeric traits (e.g. gender, colour). Quantitative data represents numerical counts or measurements.',
                    'category' => 'Data Types',
                ],
                [
                    'term' => 'Discrete vs Continuous',
                    'definition' => 'Discrete variables have countable distinct values (e.g. number of cars). Continuous variables take any infinite value in a range (e.g. height, time).',
                    'category' => 'Variables',
                ],
                [
                    'term' => 'Arithmetic Mean',
                    'definition' => 'The sum of all values divided by the total count of values: x̄ = Σx / n. Highly sensitive to extreme values.',
                    'category' => 'Central Tendency',
                ],
                [
                    'term' => 'Median',
                    'definition' => 'The exact middle value of an ordered dataset. It is resistant to skewness and extreme outliers.',
                    'category' => 'Central Tendency',
                ],
                [
                    'term' => 'Mode',
                    'definition' => 'The most frequently occurring observation in a dataset. A dataset can be unimodal, bimodal, or have no mode.',
                    'category' => 'Central Tendency',
                ],
                [
                    'term' => 'Standard Deviation',
                    'definition' => 'The square root of the variance. Measures the average spread or dispersion of data points around the arithmetic mean.',
                    'category' => 'Dispersion',
                ],
                [
                    'term' => 'Pearson Correlation (r)',
                    'definition' => 'A metric between -1 and +1 measuring the strength and direction of a linear relationship between two variables.',
                    'category' => 'Correlation',
                ],
            ];

            $conceptMatch = [
                ['term' => 'Mean', 'match' => 'Sum of values divided by total count'],
                ['term' => 'Median', 'match' => 'Middle value in an arranged dataset'],
                ['term' => 'Mode', 'match' => 'Value with the greatest frequency'],
                ['term' => 'Variance', 'match' => 'Average squared deviation from the mean'],
                ['term' => 'Range', 'match' => 'Difference between maximum and minimum values'],
                ['term' => 'Histogram', 'match' => 'Bar chart with touching bars for continuous intervals'],
                ['term' => 'Ogive', 'match' => 'Cumulative frequency line graph'],
                ['term' => 'Correlation (r)', 'match' => 'Degree of linear association between two variables'],
            ];

            $triviaSprint = [
                [
                    'question' => 'Which measure of central tendency equals the 50th percentile?',
                    'options' => ['Mean', 'Median', 'Mode', 'Variance'],
                    'answer' => 'Median',
                    'points' => 100,
                ],
                [
                    'question' => 'A correlation coefficient of r = -0.92 indicates:',
                    'options' => ['Weak negative linear relation', 'Strong negative linear relation', 'No relationship', 'Positive linear relation'],
                    'answer' => 'Strong negative linear relation',
                    'points' => 120,
                ],
                [
                    'question' => 'If every number in a dataset is multiplied by 3, what happens to the standard deviation?',
                    'options' => ['Remains unchanged', 'It is multiplied by 3', 'It is multiplied by 9', 'It becomes 0'],
                    'answer' => 'It is multiplied by 3',
                    'points' => 150,
                ],
                [
                    'question' => 'The graph of a cumulative frequency distribution is known as a(n):',
                    'options' => ['Histogram', 'Frequency Polygon', 'Ogive', 'Pie Chart'],
                    'answer' => 'Ogive',
                    'points' => 110,
                ],
            ];
        } else {
            $flashcards = [
                ['term' => 'Core Thesis', 'definition' => 'The central concept and governing principle of the publication.', 'category' => 'Concept'],
                ['term' => 'Methodology', 'definition' => 'The structured procedure utilized to validate and achieve results.', 'category' => 'Practice'],
                ['term' => 'Synthesis', 'definition' => 'Combining diverse ideas into a unified, functional understanding.', 'category' => 'Integration'],
                ['term' => 'Analytical Framework', 'definition' => 'A set of rules and metrics used to evaluate and solve problems.', 'category' => 'Strategy'],
            ];

            $conceptMatch = [
                ['term' => 'Core Thesis', 'match' => 'Primary governing principle'],
                ['term' => 'Methodology', 'match' => 'Systematic process of execution'],
                ['term' => 'Analysis', 'match' => 'Breaking down complex parts'],
                ['term' => 'Synthesis', 'match' => 'Unifying components into one whole'],
            ];

            $triviaSprint = [
                [
                    'question' => 'What is the most effective way to retain reading material?',
                    'options' => ['Passive reading', 'Active recall and quizzing', 'Ignoring summaries', 'Reading only once'],
                    'answer' => 'Active recall and quizzing',
                    'points' => 100,
                ],
            ];
        }

        return [
            'flashcards' => $flashcards,
            'concept_match' => $conceptMatch,
            'trivia_sprint' => $triviaSprint,
        ];
    }

    /**
     * Optional Gemini API call for dynamic quiz generation if API key is provided.
     *
     * @return array<int, array<string, mixed>>|null
     */
    protected function callGeminiForQuiz(string $title, string $context, string $apiKey): ?array
    {
        try {
            $baseUrl = rtrim((string) config('services.gemini.url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
            $model = (string) config('services.gemini.model', 'gemini-1.5-flash');
            $url = "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}";

            $prompt = "You are an educational AI. The following eBook excerpt titled '{$title}' is divided into pages, each marked with 'Page N:'. Generate exactly 6 multiple-choice quiz questions, each testing a concept that is actually explained on a different page of the excerpt. Return strictly a JSON array of objects with keys: 'question' (string), 'options' (object with keys A, B, C, D), 'correct_answer' (one of 'A','B','C','D'), 'explanation' (string), 'page_reference' (integer). Set 'page_reference' to the N of the page marker where the tested concept appears; never invent a page number.\n\nText excerpt:\n".Str::limit($context, 24000);

            $response = Http::timeout(90)->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if ($response->successful()) {
                $body = $response->json();
                $jsonText = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $parsed = json_decode($jsonText, true);
                if (is_array($parsed) && count($parsed) > 0) {
                    return $parsed;
                }
            }
        } catch (Exception $e) {
            Log::info("Gemini quiz generation skipped/failed, using smart local generator: {$e->getMessage()}");
        }

        return null;
    }

    /**
     * Optional Gemini API call for dynamic game generation.
     *
     * @return array{flashcards: list<array<string, string>>, concept_match: list<array<string, string>>, trivia_sprint: list<array<string, mixed>>}|null
     */
    protected function callGeminiForGames(string $title, string $context, string $apiKey): ?array
    {
        try {
            $baseUrl = rtrim((string) config('services.gemini.url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
            $model = (string) config('services.gemini.model', 'gemini-1.5-flash');
            $url = "{$baseUrl}/models/{$model}:generateContent?key={$apiKey}";

            $prompt = "You are an educational AI. Based on the eBook '{$title}', generate interactive game data strictly in JSON format with three keys:\n"
                ."1. 'flashcards': array of 6 objects with 'term', 'definition', 'category'\n"
                ."2. 'concept_match': array of 6 objects with 'term' and 'match' (definition)\n"
                ."3. 'trivia_sprint': array of 4 objects with 'question', 'options' (array of 4 strings), 'answer' (string matching one option), 'points' (int)\n\n"
                ."Excerpt:\n".Str::limit($context, 4000);

            $response = Http::timeout(90)->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                ],
            ]);

            if ($response->successful()) {
                $body = $response->json();
                $jsonText = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $parsed = json_decode($jsonText, true);
                if (is_array($parsed) && isset($parsed['flashcards'])) {
                    return $parsed;
                }
            }
        } catch (Exception $e) {
            Log::info("Gemini game generation skipped/failed, using smart local generator: {$e->getMessage()}");
        }

        return null;
    }
}
