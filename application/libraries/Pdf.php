<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pdf {

    function __construct() {
        // Load TCPDF from vendor directory (preferred location)
        if(file_exists(APPPATH . '../vendor/autoload.php')) {
            require_once APPPATH . '../vendor/autoload.php';
            // If TCPDF is installed via composer, it will be available through autoloader
        } elseif(file_exists(APPPATH . 'third_party/tcpdf/tcpdf.php')) {
            require_once(APPPATH . 'third_party/tcpdf/tcpdf.php');
        } elseif(file_exists(APPPATH . 'third_party/tcpdf_min/tcpdf.php')) {
            require_once(APPPATH . 'third_party/tcpdf_min/tcpdf.php');
        } else {
            show_error('TCPDF library not found. Please install via Composer: composer require tecnickcom/tcpdf');
        }
    }

    public function create() {
        // Check if TCPDF class exists (either loaded via composer or directly)
        if(class_exists('TCPDF')) {
            return new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        } else {
            show_error('TCPDF class not available. Please ensure the library is properly installed.');
        }
    }
}