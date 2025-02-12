<?php
if (!defined('ABSPATH')) exit;

class BibleStudyAI_VerseDetector {
    // Standard Bible book names and their variations
    private $bible_books = array(
        'Genesis' => array('Gen', 'Ge', 'Gn'),
        'Exodus' => array('Exo', 'Ex', 'Exod'),
        'Leviticus' => array('Lev', 'Le', 'Lv'),
        'Numbers' => array('Num', 'Nu', 'Nm', 'Nb'),
        'Deuteronomy' => array('Deut', 'Dt', 'De'),
        'Joshua' => array('Josh', 'Jos', 'Jsh'),
        'Judges' => array('Judg', 'Jdg', 'Jg', 'Jdgs'),
        'Ruth' => array('Rth', 'Ru'),
        '1 Samuel' => array('1 Sam', '1 Sa', '1Samuel', '1S', 'I Sa', 'I Sam', 'I Samuel', 'First Samuel'),
        '2 Samuel' => array('2 Sam', '2 Sa', '2Samuel', '2S', 'II Sa', 'II Sam', 'II Samuel', 'Second Samuel'),
        '1 Kings' => array('1 Kgs', '1 Ki', '1Kings', '1K', 'I Kgs', 'I Ki', 'First Kings'),
        '2 Kings' => array('2 Kgs', '2 Ki', '2Kings', '2K', 'II Kgs', 'II Ki', 'Second Kings'),
        '1 Chronicles' => array('1 Chr', '1 Ch', '1Chronicles', 'I Chr', 'First Chronicles'),
        '2 Chronicles' => array('2 Chr', '2 Ch', '2Chronicles', 'II Chr', 'Second Chronicles'),
        'Ezra' => array('Ezr', 'Ez'),
        'Nehemiah' => array('Neh', 'Ne'),
        'Esther' => array('Est', 'Es'),
        'Job' => array('Jb'),
        'Psalms' => array('Ps', 'Psalm', 'Psa', 'Psm', 'Pss'),
        'Proverbs' => array('Prov', 'Pro', 'Prv', 'Pr'),
        'Ecclesiastes' => array('Eccl', 'Ec', 'Ecc', 'Qoh'),
        'Song of Solomon' => array('Song', 'So', 'SOS', 'Song of Songs', 'Canticle of Canticles', 'Canticles'),
        'Isaiah' => array('Isa', 'Is'),
        'Jeremiah' => array('Jer', 'Je', 'Jr'),
        'Lamentations' => array('Lam', 'La'),
        'Ezekiel' => array('Ezek', 'Eze', 'Ezk'),
        'Daniel' => array('Dan', 'Da', 'Dn'),
        'Hosea' => array('Hos', 'Ho'),
        'Joel' => array('Jl'),
        'Amos' => array('Am'),
        'Obadiah' => array('Obad', 'Ob'),
        'Jonah' => array('Jon', 'Jnh'),
        'Micah' => array('Mic', 'Mc'),
        'Nahum' => array('Nah', 'Na'),
        'Habakkuk' => array('Hab', 'Hb'),
        'Zephaniah' => array('Zeph', 'Zep', 'Zp'),
        'Haggai' => array('Hag', 'Hg'),
        'Zechariah' => array('Zech', 'Zec', 'Zc'),
        'Malachi' => array('Mal', 'Ml'),
        'Matthew' => array('Matt', 'Mt'),
        'Mark' => array('Mk', 'Mr'),
        'Luke' => array('Lk', 'Lu'),
        'John' => array('Jn', 'Jhn'),
        'Acts' => array('Act', 'Ac'),
        'Romans' => array('Rom', 'Ro', 'Rm'),
        '1 Corinthians' => array('1 Cor', '1 Co', 'I Cor', 'First Corinthians'),
        '2 Corinthians' => array('2 Cor', '2 Co', 'II Cor', 'Second Corinthians'),
        'Galatians' => array('Gal', 'Ga'),
        'Ephesians' => array('Eph', 'Ep'),
        'Philippians' => array('Phil', 'Php', 'Pp'),
        'Colossians' => array('Col', 'Co'),
        '1 Thessalonians' => array('1 Thess', '1 Th', 'I Thess', 'First Thessalonians'),
        '2 Thessalonians' => array('2 Thess', '2 Th', 'II Thess', 'Second Thessalonians'),
        '1 Timothy' => array('1 Tim', '1 Ti', 'I Tim', 'First Timothy'),
        '2 Timothy' => array('2 Tim', '2 Ti', 'II Tim', 'Second Timothy'),
        'Titus' => array('Tit', 'Ti'),
        'Philemon' => array('Phlm', 'Phm', 'Pm'),
        'Hebrews' => array('Heb', 'He'),
        'James' => array('Jas', 'Jm'),
        '1 Peter' => array('1 Pet', '1 Pe', 'I Pet', 'First Peter'),
        '2 Peter' => array('2 Pet', '2 Pe', 'II Pet', 'Second Peter'),
        '1 John' => array('1 Jn', '1 Jo', 'I Jo', 'I John', 'First John'),
        '2 John' => array('2 Jn', '2 Jo', 'II Jo', 'II John', 'Second John'),
        '3 John' => array('3 Jn', '3 Jo', 'III Jo', 'III John', 'Third John'),
        'Jude' => array('Jud', 'Jd'),
        'Revelation' => array('Rev', 'Re', 'The Revelation')
    );

    // Maximum chapter numbers for each book
    private $max_chapters = array(
        'Genesis' => 50, 'Exodus' => 40, 'Leviticus' => 27, 'Numbers' => 36, 'Deuteronomy' => 34,
        'Joshua' => 24, 'Judges' => 21, 'Ruth' => 4, '1 Samuel' => 31, '2 Samuel' => 24,
        '1 Kings' => 22, '2 Kings' => 25, '1 Chronicles' => 29, '2 Chronicles' => 36, 'Ezra' => 10,
        'Nehemiah' => 13, 'Esther' => 10, 'Job' => 42, 'Psalms' => 150, 'Proverbs' => 31,
        'Ecclesiastes' => 12, 'Song of Solomon' => 8, 'Isaiah' => 66, 'Jeremiah' => 52,
        'Lamentations' => 5, 'Ezekiel' => 48, 'Daniel' => 12, 'Hosea' => 14, 'Joel' => 3,
        'Amos' => 9, 'Obadiah' => 1, 'Jonah' => 4, 'Micah' => 7, 'Nahum' => 3,
        'Habakkuk' => 3, 'Zephaniah' => 3, 'Haggai' => 2, 'Zechariah' => 14, 'Malachi' => 4,
        'Matthew' => 28, 'Mark' => 16, 'Luke' => 24, 'John' => 21, 'Acts' => 28,
        'Romans' => 16, '1 Corinthians' => 16, '2 Corinthians' => 13, 'Galatians' => 6,
        'Ephesians' => 6, 'Philippians' => 4, 'Colossians' => 4, '1 Thessalonians' => 5,
        '2 Thessalonians' => 3, '1 Timothy' => 6, '2 Timothy' => 4, 'Titus' => 3,
        'Philemon' => 1, 'Hebrews' => 13, 'James' => 5, '1 Peter' => 5, '2 Peter' => 3,
        '1 John' => 5, '2 John' => 1, '3 John' => 1, 'Jude' => 1, 'Revelation' => 22
    );

    private $verse_pattern = '/(?:(?:I|II|III|IV|V|\d)\s*)?[A-Za-z]+\.?\s+\d+(?::\d+(?:-\d+)?)?/i';

    public function detect_verses($text) {
        preg_match_all($this->verse_pattern, $text, $matches);
        return array_filter($matches[0], array($this, 'validate_reference'));
    }

    public function add_verse_links($text) {
        return preg_replace_callback($this->verse_pattern, function($match) {
            $reference = $match[0];
            if ($this->validate_reference($reference)) {
                $url = $this->get_bible_gateway_url($reference);
                return "<a href='{$url}' class='bible-reference' target='_blank' rel='noopener noreferrer'>{$reference}</a>";
            }
            return $reference;
        }, $text);
    }

    private function validate_reference($reference) {
        // Extract book, chapter, and verse information
        if (!preg_match('/^((?:I|II|III|IV|V|\d)?\s*[A-Za-z]+\.?)\s+(\d+)(?::(\d+)(?:-(\d+))?)?$/i', $reference, $parts)) {
            return false;
        }

        $book = trim($parts[1]);
        $chapter = intval($parts[2]);
        $verse_start = isset($parts[3]) ? intval($parts[3]) : null;
        $verse_end = isset($parts[4]) ? intval($parts[4]) : null;

        // Standardize book name
        $standard_book = $this->standardize_book_name($book);
        if (!$standard_book) {
            return false;
        }

        // Validate chapter number
        if (!isset($this->max_chapters[$standard_book]) || $chapter < 1 || $chapter > $this->max_chapters[$standard_book]) {
            return false;
        }

        // If verses are specified, validate them
        // Note: We don't validate exact verse numbers as they can vary by translation
        if ($verse_start !== null) {
            if ($verse_start < 1 || ($verse_end !== null && $verse_end < $verse_start)) {
                return false;
            }
        }

        return true;
    }

    private function standardize_book_name($book) {
        $book = trim($book);
        
        // Direct match
        if (isset($this->max_chapters[$book])) {
            return $book;
        }

        // Check variations
        foreach ($this->bible_books as $standard => $variations) {
            if (in_array($book, $variations, true)) {
                return $standard;
            }
        }

        // Case-insensitive search
        $book_lower = strtolower($book);
        foreach ($this->bible_books as $standard => $variations) {
            if (strtolower($standard) === $book_lower) {
                return $standard;
            }
            foreach ($variations as $variation) {
                if (strtolower($variation) === $book_lower) {
                    return $standard;
                }
            }
        }

        return false;
    }

    private function get_bible_gateway_url($reference) {
        // Standardize the reference format
        if (preg_match('/^((?:I|II|III|IV|V|\d)?\s*[A-Za-z]+\.?)\s+(\d+(?::\d+(?:-\d+)?)?)$/i', $reference, $parts)) {
            $book = $this->standardize_book_name($parts[1]);
            $chapter_verse = $parts[2];
            
            if ($book) {
                $reference = $book . ' ' . $chapter_verse;
            }
        }

        // URL encode the reference
        $reference = urlencode($reference);
        return "https://www.biblegateway.com/passage/?search={$reference}&version=NIV";
    }
}