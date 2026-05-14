<?php
// Language Switcher Component - Include this in all pages after session_start()
// Add before any HTML output

// Include language handler
require_once 'language.php';

// Function to generate language switcher HTML
function get_language_switcher() {
    global $available_languages, $current_lang;
    
    $html = '<div class="language-switcher">';
    $html .= '<div class="dropdown">';
    $html .= '<button class="dropbtn"><i class="fas fa-globe"></i> ' . ($current_lang == 'en' ? 'English' : 'Ikinyarwanda') . ' <i class="fas fa-chevron-down"></i></button>';
    $html .= '<div class="dropdown-content">';
    
    foreach ($available_languages as $code => $name) {
        $active_class = ($current_lang == $code) ? 'active-lang' : '';
        $html .= '<a href="language.php?lang=' . $code . '" class="' . $active_class . '">';
        $html .= ($code == 'en' ? '🇬🇧 ' : '🇷🇼 ') . $name;
        $html .= '</a>';
    }
    
    $html .= '</div></div></div>';
    
    return $html;
}

// CSS for language switcher (add to your existing styles)
function get_language_switcher_css() {
    return '
    .language-switcher {
        position: relative;
        display: inline-block;
        margin-left: auto;
    }
    
    .dropbtn {
        background: rgba(255,235,59,0.2);
        color: var(--accent-yellow);
        padding: 8px 16px;
        font-size: 14px;
        font-weight: bold;
        border: 1px solid var(--accent-yellow);
        border-radius: 30px;
        cursor: pointer;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    
    .dropbtn:hover {
        background: var(--accent-yellow);
        color: #000;
        transform: translateY(-2px);
    }
    
    .dropdown {
        position: relative;
        display: inline-block;
    }
    
    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        background: linear-gradient(135deg, #0d47a1, #051937);
        min-width: 160px;
        box-shadow: 0 8px 16px rgba(0,0,0,0.3);
        border-radius: 12px;
        z-index: 1001;
        border: 1px solid var(--accent-yellow);
        backdrop-filter: blur(10px);
    }
    
    .dropdown-content a {
        color: white;
        padding: 12px 16px;
        text-decoration: none;
        display: block;
        transition: all 0.3s ease;
        border-radius: 8px;
        margin: 4px;
    }
    
    .dropdown-content a:hover {
        background: rgba(255,235,59,0.2);
        color: var(--accent-yellow);
    }
    
    .dropdown-content a.active-lang {
        background: var(--accent-yellow);
        color: #000;
    }
    
    .dropdown:hover .dropdown-content {
        display: block;
    }
    
    @media (max-width: 768px) {
        .dropbtn span {
            display: none;
        }
        .dropbtn {
            padding: 6px 12px;
        }
    }
    ';
}
?>