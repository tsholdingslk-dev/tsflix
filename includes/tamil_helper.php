<?php
/**
 * Tamil Text Helper Functions
 * Provides utilities for handling Tamil text and Unicode
 */

class TamilHelper {
    
    /**
     * Check if text contains Tamil characters
     */
    public static function isTamilText($text) {
        return preg_match('/[\x{0B80}-\x{0BFF}]/u', $text);
    }
    
    /**
     * Get appropriate CSS class for Tamil text
     */
    public static function getTamilClass($text, $type = 'body') {
        if (self::isTamilText($text)) {
            switch ($type) {
                case 'heading':
                    return 'tamil-heading';
                case 'title':
                    return 'movie-title';
                case 'description':
                    return 'movie-description';
                case 'small':
                    return 'tamil-small';
                case 'bold':
                    return 'tamil-bold';
                case 'italic':
                    return 'tamil-italic';
                default:
                    return 'tamil-text';
            }
        }
        return '';
    }
    
    /**
     * Format text with appropriate Tamil styling
     */
    public static function formatText($text, $type = 'body', $attributes = []) {
        $tamilClass = self::getTamilClass($text, $type);
        $class = $tamilClass ? 'class="' . $tamilClass . '"' : '';
        
        $attrString = '';
        foreach ($attributes as $key => $value) {
            $attrString .= ' ' . $key . '="' . htmlspecialchars($value) . '"';
        }
        
        return '<span ' . $class . $attrString . '>' . htmlspecialchars($text) . '</span>';
    }
    
    /**
     * Format movie title with Tamil support
     */
    public static function formatMovieTitle($title) {
        return self::formatText($title, 'title');
    }
    
    /**
     * Format movie description with Tamil support
     */
    public static function formatMovieDescription($description) {
        return self::formatText($description, 'description');
    }
    
    /**
     * Format heading with Tamil support
     */
    public static function formatHeading($text, $level = 1) {
        $tamilClass = self::getTamilClass($text, 'heading');
        $class = $tamilClass ? 'class="' . $tamilClass . '"' : '';
        
        return '<h' . $level . ' ' . $class . '>' . htmlspecialchars($text) . '</h' . $level . '>';
    }
    
    /**
     * Format paragraph with Tamil support
     */
    public static function formatParagraph($text) {
        $tamilClass = self::getTamilClass($text);
        $class = $tamilClass ? 'class="' . $tamilClass . '"' : '';
        
        return '<p ' . $class . '>' . htmlspecialchars($text) . '</p>';
    }
    
    /**
     * Format button text with Tamil support
     */
    public static function formatButton($text, $class = 'btn btn-primary') {
        $tamilClass = self::getTamilClass($text);
        $fullClass = $tamilClass ? $class . ' ' . $tamilClass : $class;
        
        return '<button class="' . $fullClass . '">' . htmlspecialchars($text) . '</button>';
    }
    
    /**
     * Format badge with Tamil support
     */
    public static function formatBadge($text, $class = 'badge bg-primary') {
        $tamilClass = self::getTamilClass($text);
        $fullClass = $tamilClass ? $class . ' ' . $tamilClass : $class;
        
        return '<span class="' . $fullClass . '">' . htmlspecialchars($text) . '</span>';
    }
    
    /**
     * Format card title with Tamil support
     */
    public static function formatCardTitle($title) {
        $tamilClass = self::getTamilClass($title, 'title');
        $class = $tamilClass ? 'class="card-title ' . $tamilClass . '"' : 'class="card-title"';
        
        return '<h5 ' . $class . '>' . htmlspecialchars($title) . '</h5>';
    }
    
    /**
     * Format card text with Tamil support
     */
    public static function formatCardText($text) {
        $tamilClass = self::getTamilClass($text);
        $class = $tamilClass ? 'class="card-text ' . $tamilClass . '"' : 'class="card-text"';
        
        return '<p ' . $class . '>' . htmlspecialchars($text) . '</p>';
    }
    
    /**
     * Get Tamil font CSS link
     */
    public static function getTamilFontCSS() {
        return '<link rel="stylesheet" href="assets/css/tamil-fonts.css">';
    }
    
    /**
     * Get Tamil font preload links
     */
    public static function getTamilFontPreload() {
        return '
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@400;600;700&display=swap" as="style" onload="this.onload=null;this.rel=\'stylesheet\'">
        <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@400;600;700&display=swap"></noscript>';
    }
    
    /**
     * Ensure proper UTF-8 encoding
     */
    public static function ensureUTF8($text) {
        if (!mb_check_encoding($text, 'UTF-8')) {
            return mb_convert_encoding($text, 'UTF-8', 'auto');
        }
        return $text;
    }
    
    /**
     * Clean Tamil text for display
     */
    public static function cleanTamilText($text) {
        $text = self::ensureUTF8($text);
        $text = trim($text);
        $text = preg_replace('/\s+/', ' ', $text); // Remove extra whitespace
        return $text;
    }
    
    /**
     * Get Tamil text length
     */
    public static function getTamilTextLength($text) {
        return mb_strlen($text, 'UTF-8');
    }
    
    /**
     * Truncate Tamil text
     */
    public static function truncateTamilText($text, $length = 100, $suffix = '...') {
        $text = self::cleanTamilText($text);
        if (self::getTamilTextLength($text) <= $length) {
            return $text;
        }
        
        return mb_substr($text, 0, $length, 'UTF-8') . $suffix;
    }
    
    /**
     * Format Tamil text for database storage
     */
    public static function formatForDatabase($text) {
        $text = self::ensureUTF8($text);
        $text = trim($text);
        return $text;
    }
    
    /**
     * Format Tamil text for HTML output
     */
    public static function formatForHTML($text) {
        $text = self::cleanTamilText($text);
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
?>
