<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_Handler {
    private $client;
    private $request_handler;
    private $content_crawler;
    private $verse_detector;
    private $is_followup = false;

    public function __construct() {
        $options = get_option('bible_study_ai_options');
        $this->initialize_client($options);
        $this->request_handler = new BibleStudyAI_RequestHandler();
        $this->content_crawler = new BibleStudyAI_ContentCrawler();
        $this->verse_detector = new BibleStudyAI_VerseDetector();
    }

    private function initialize_client($options) {
        if (!empty($options['api_key'])) {
            $this->client = new BibleStudyAI_OpenAIClient($options['api_key']);
        }
    }

    public function get_ai_response($prompt, $is_followup = false) {
        if (!$this->client) {
            return array('error' => 'API key is not configured');
        }

        $this->is_followup = $is_followup;

        try {
            // Get relevant website content
            $relevant_content = $this->content_crawler->search_relevant_content($prompt);
            
            // Detect any Bible verses in the prompt
            $verses = $this->verse_detector->detect_verses($prompt);
            
            // Build the enhanced prompt
            $enhanced_prompt = $this->build_enhanced_prompt($prompt, $relevant_content, $verses);
            
            // Get the response from the AI
            $response = $this->client->generate_response($enhanced_prompt);
            
            // Process the response
            if (!empty($response['response'])) {
                $formatted_response = $this->format_response($response['response']);
                $response['response'] = $this->verse_detector->add_verse_links($formatted_response);
                return array(
                    'success' => true,
                    'response' => $response['response']
                );
            } else {
                return array(
                    'success' => false,
                    'error' => 'No response received from AI'
                );
            }
        } catch (Exception $e) {
            error_log('Bible Study AI Error: ' . $e->getMessage());
            return array(
                'success' => false,
                'error' => $e->getMessage()
            );
        }
    }

    private function format_response($response) {
        // Remove any existing "-A Response:" prefix
        $response = preg_replace('/^-A Response:\s*/', '', $response);
        
        // Clean up formatting
        $response = preg_replace('/\n{3,}/', "\n\n", $response);
        $response = trim($response);

        return "-A Response:\n\n" . $response;
    }

    private function build_enhanced_prompt($user_prompt, $relevant_content, $verses) {
        // Analyze the prompt to determine if it needs structured response
        $needs_structured_response = $this->should_use_structured_response($user_prompt);

        if ($needs_structured_response) {
            $system_context = "You are -A, a knowledgeable Bible study assistant. For this question that needs comprehensive guidance:

1. Begin with a warm, empathetic acknowledgment
2. Share biblical perspective with scripture references
3. Discuss practical applications
4. Provide specific guidance
5. Include additional scripture support
6. End with reflection questions

IMPORTANT:
- Follow this structure naturally without labeling sections
- Use conversational transitions between topics
- Include scripture references in parentheses (Book Chapter:Verse)
- Keep the tone warm and personal
- Make sure the response flows naturally";

        } else {
            $system_context = "You are -A, a knowledgeable and friendly Bible study assistant. Provide a natural, conversational response:

IMPORTANT GUIDELINES:
1. Keep responses warm, natural, and conversational
2. Address the question directly and clearly
3. Include relevant scripture references naturally (Book Chapter:Verse)
4. Use a friendly, engaging tone
5. Focus on what's specifically asked
6. Only include guidance or reflection questions if directly relevant

Remember:
- Write as if having a natural conversation
- Keep explanations clear and accessible
- Include Bible verses naturally in your explanation
- Adjust your response style to match the question's nature
- Be concise but thorough
- Stay focused on the specific question";
        }

        // Add relevant website content if available
        if (!empty($relevant_content)) {
            $system_context .= "\n\nRelevant context from our website:\n\n";
            foreach ($relevant_content as $content) {
                $system_context .= $content . "\n\n";
            }
        }

        // Add detected Bible verses for additional context
        if (!empty($verses)) {
            $system_context .= "\nDetected Bible references: " . implode(', ', $verses) . "\n";
            $system_context .= "Please incorporate these verses and related passages naturally into your response.";
        }

        return array(
            'system' => $system_context,
            'user' => $user_prompt
        );
    }

    private function should_use_structured_response($prompt) {
        // Keywords that suggest a need for comprehensive guidance
        $structured_keywords = array(
            'explain',
            'understand',
            'help me',
            'guide',
            'teach',
            'learn about',
            'what does',
            'how do',
            'meaning of',
            'interpret',
            'study',
            'deeper',
            'background',
            'context'
        );

        // Convert prompt to lowercase for case-insensitive matching
        $prompt_lower = strtolower($prompt);

        // Check if the prompt is a question
        $is_question = preg_match('/\?$/', trim($prompt)) === 1;

        // Check if prompt contains any structured keywords
        $has_keywords = false;
        foreach ($structured_keywords as $keyword) {
            if (strpos($prompt_lower, $keyword) !== false) {
                $has_keywords = true;
                break;
            }
        }

        // Check prompt length (longer prompts might need structured responses)
        $is_long_prompt = str_word_count($prompt) > 15;

        // Determine if prompt needs structured response
        return ($is_question && $has_keywords) || ($is_long_prompt && $has_keywords);
    }
}