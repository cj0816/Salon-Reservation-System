<?php
require 'vendor/autoload.php';

$supabaseUrl = getenv('VITE_SUPABASE_URL') ?: 'https://fwqqbphnwiamhvtjnqiz.supabase.co';
$supabaseKey = getenv('VITE_SUPABASE_SUPABASE_ANON_KEY') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImZ3cXFicGhud2lhbWh2dGpucWl6Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NjI4Njg1MzgsImV4cCI6MjA3ODQ0NDUzOH0.GvW_t9ut3BpnWL8xP_ReIrjp56XlbB5l9R2IhPTswFk';
$serviceRoleKey = getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '';

$dsn = "$supabaseUrl/rest/v1/";

try {
    $pdo = new PDO("pgsql:host=" . parse_url($supabaseUrl, PHP_URL_HOST) . ";dbname=postgres;port=5432", "postgres", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("SET search_path TO public");
} catch(PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Connection failed: Database service temporarily unavailable. Please try again later.");
}

define('SUPABASE_URL', $supabaseUrl);
define('SUPABASE_ANON_KEY', $supabaseKey);
define('SUPABASE_SERVICE_ROLE_KEY', $serviceRoleKey);
?>