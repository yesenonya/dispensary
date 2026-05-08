<?php
/**
 * Simple PDF Generator for Reports
 * Generates PDF documents without external dependencies
 */
class SimplePDF {
    private $pdf;
    private $page;
    private $y;
    private $margin;
    private $width;
    private $height;
    
    public function __construct() {
        $this->pdf = '%PDF-1.4' . "\n";
        $this->page = 1;
        $this->y = 800;
        $this->margin = 50;
        $this->width = 612;
        $this->height = 792;
        $this->objects = [];
        $this->currentObject = 1;
    }
    
    private function addObject($data) {
        $objId = $this->currentObject++;
        $this->objects[$objId] = $data;
        return $objId;
    }
    
    private function stream($text) {
        $this->pdf .= $text . "\n";
    }
    
    public function addPage() {
        $pageObj = $this->addObject("<< /Type /Page /Parent 3 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 {$this->width} {$this->height}] /Contents 5 0 R >>");
        return $pageObj;
    }
    
    public function addText($x, $y, $text, $size = 12) {
        $content = "BT /F1 {$size} Tf {$x} {$y} Td (" . $this->escape($text) . ") Tj ET\n";
        return $content;
    }
    
    private function escape($text) {
        return str_replace(['\\', '(', ')', "\n", "\r", "\t"], ['\\\\', '\\(', '\\)', '\\n', '\\r', '\\t'], $text);
    }
    
    public function generateReport($title, $period, $data) {
        // Add catalog
        $this->stream("1 0 obj");
        $this->stream("<< /Type /Catalog /Pages 2 0 R >>");
        $this->stream("endobj");
        
        // Add pages tree
        $this->stream("2 0 obj");
        $this->stream("<< /Type /Pages /Kids [3 0 R] /Count 1 >>");
        $this->stream("endobj");
        
        // Add page
        $this->stream("3 0 obj");
        $this->stream("<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$this->width} {$this->height}] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>");
        $this->stream("endobj");
        
        // Add page content
        $content = "BT\n";
        
        // Title - Large and bold
        $content .= "/F2 18 Tf\n";
        $content .= "50 750 Td (" . $this->escape($title) . ") Tj\n";
        
        // Period info - Medium size
        $content .= "0 -25 Td\n";
        $content .= "/F1 12 Tf\n";
        $content .= "50 725 Td (" . $this->escape("Report Period: " . $period) . ") Tj\n";
        
        // Add generation info
        $content .= "0 -15 Td\n";
        if (isset($data['summary']['Generated'])) {
            $content .= "50 710 Td (" . $this->escape("Generated: " . $data['summary']['Generated']) . ") Tj\n";
        }
        
        // Executive Summary Section
        $content .= "0 -30 Td\n";
        $content .= "/F2 14 Tf\n";
        $content .= "50 680 Td (" . $this->escape("EXECUTIVE SUMMARY") . ") Tj\n";
        
        // Draw line under section title
        $content .= "0 -5 Td\n";
        $content .= "0.5 w\n";
        $content .= "50 675 m 550 675 l S\n";
        
        // Summary data in two columns
        $content .= "/F1 11 Tf\n";
        $y = 650;
        $xLeft = 70;
        $xRight = 320;
        
        $summaryItems = array_slice($data['summary'], 0, 8); // First 8 items
        $midPoint = ceil(count($summaryItems) / 2);
        
        for ($i = 0; $i < $midPoint && $i < count($summaryItems); $i++) {
            $label = array_keys($summaryItems)[$i];
            $value = $summaryItems[$label];
            
            // Left column - Label and value
            $content .= "{$xLeft} {$y} Td (" . $this->escape($label . ":") . ") Tj\n";
            $content .= "0 -12 Td\n";
            $content .= "20 0 Td\n"; // Indent value
            $content .= "{$xLeft} {$y} Td (" . $this->escape($value) . ") Tj\n";
            
            // Right column if exists
            if ($i + $midPoint < count($summaryItems)) {
                $rightLabel = array_keys($summaryItems)[$i + $midPoint];
                $rightValue = $summaryItems[$rightLabel];
                
                // Move to right column position
                $content .= "0 12 Td\n"; // Move back up
                $content .= ($xRight - $xLeft - 20) . " 0 Td\n"; // Move to right column
                
                // Right column - Label and value
                $content .= "0 -12 Td\n";
                $content .= "{$xRight} {$y} Td (" . $this->escape($rightLabel . ":") . ") Tj\n";
                $content .= "0 -12 Td\n";
                $content .= "20 0 Td\n"; // Indent value
                $content .= "{$xRight} {$y} Td (" . $this->escape($rightValue) . ") Tj\n";
            }
            
            // Move to next row
            $content .= "0 12 Td\n"; // Move back up
            $content .= "-{$xLeft} 0 Td\n"; // Move back to left
            $content .= "0 -35 Td\n"; // Move to next row
            $y -= 35;
        }
        
        // Add transactions if available
        if (!empty($data['transactions'])) {
            $content .= "0 -20 Td\n";
            $content .= "/F2 14 Tf\n";
            $content .= "50 450 Td (" . $this->escape("TRANSACTION DETAILS") . ") Tj\n";
            
            // Draw line under section title
            $content .= "0 -5 Td\n";
            $content .= "0.5 w\n";
            $content .= "50 445 m 550 445 l S\n";
            
            $y = 420;
            $content .= "/F1 9 Tf\n"; // Smaller font for transactions
            
            foreach ($data['transactions'] as $transaction) {
                if ($y < 100) break; // Avoid going off page
                
                // Handle long lines by wrapping
                $maxWidth = 80;
                $lines = $this->wrapText($transaction, $maxWidth);
                
                foreach ($lines as $line) {
                    $content .= "50 {$y} Td (" . $this->escape($line) . ") Tj\n";
                    $content .= "0 -12 Td\n";
                    $y -= 12;
                    
                    if ($y < 100) break 2; // Break both loops if page is full
                }
            }
        }
        
        // Footer
        $content .= "50 80 Td\n";
        $content .= "/F1 8 Tf\n";
        $content .= "(Generated by Dispensary Management System) Tj\n";
        $content .= "0 -10 Td\n";
        $content .= "(Page 1 of 1) Tj\n";
        
        $content .= "ET\n";
        
        $this->stream("4 0 obj");
        $this->stream("<< /Length " . strlen($content) . " >>");
        $this->stream("stream");
        $this->stream($content);
        $this->stream("endstream");
        $this->stream("endobj");
        
        // Add fonts
        $this->stream("5 0 obj");
        $this->stream("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>");
        $this->stream("endobj");
        
        $this->stream("6 0 obj");
        $this->stream("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>");
        $this->stream("endobj");
        
        // Add cross-reference table
        $xrefOffset = strlen($this->pdf);
        $this->stream("xref");
        $this->stream("0 " . ($this->currentObject));
        $this->stream("0000000000 65535 f ");
        
        for ($i = 1; $i < $this->currentObject; $i++) {
            $this->stream(sprintf("%010d 00000 n ", $this->getOffset($i)));
        }
        
        // Add trailer
        $this->stream("trailer");
        $this->stream("<< /Size {$this->currentObject} /Root 1 0 R >>");
        $this->stream("startxref");
        $this->stream($xrefOffset);
        $this->stream("%%EOF");
        
        return $this->pdf;
    }
    
    private function wrapText($text, $maxLength) {
        if (strlen($text) <= $maxLength) {
            return [$text];
        }
        
        $words = explode(' ', $text);
        $lines = [];
        $currentLine = '';
        
        foreach ($words as $word) {
            if (strlen($currentLine . ' ' . $word) <= $maxLength) {
                $currentLine .= ($currentLine ? ' ' : '') . $word;
            } else {
                if ($currentLine) {
                    $lines[] = $currentLine;
                }
                $currentLine = $word;
            }
        }
        
        if ($currentLine) {
            $lines[] = $currentLine;
        }
        
        return $lines;
    }
    
    private function getOffset($objId) {
        // Simplified offset calculation
        return 100 + ($objId * 50);
    }
}

/**
 * Generate PDF Report
 */
function generatePDFReport($title, $period, $summaryData, $transactions = []) {
    $pdf = new SimplePDF();
    
    $data = [
        'summary' => $summaryData,
        'transactions' => $transactions
    ];
    
    return $pdf->generateReport($title, $period, $data);
}
?>
