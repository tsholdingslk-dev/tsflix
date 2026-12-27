<?php
/**
 * White Label Detection System
 */
class WhiteLabelDetector {
    private $db;
    private $domain;
    private $instance;
    
    public function __construct($database) {
        $this->db = $database;
        $this->domain = $this->getCurrentDomain();
    }
    
    public function detect() {
        // Check cache first
        $cached = $this->getFromCache();
        if ($cached) {
            return $cached;
        }
        
        // Query database
        $instance = $this->db->selectOne(
            "white_label_instances",
            "*",
            "brand_domain = :domain AND status = \"active\"",
            ["domain" => $this->domain]
        );
        
        if ($instance) {
            $this->instance = $instance;
            $this->cacheInstance();
            return $instance;
        }
        
        return null;
    }
    
    private function getCurrentDomain() {
        $host = $_SERVER["HTTP_HOST"] ?? $_SERVER["SERVER_NAME"] ?? "localhost";
        return strtolower($host);
    }
    
    private function getFromCache() {
        $cacheKey = "white_label_" . $this->domain;
        return apcu_fetch($cacheKey);
    }
    
    private function cacheInstance() {
        $cacheKey = "white_label_" . $this->domain;
        apcu_store($cacheKey, $this->instance, 3600); // 1 hour cache
    }
}
