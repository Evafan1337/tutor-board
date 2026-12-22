<?php

/**
 * 
 */
function resolveRoute($url, $link)
{
    if (preg_match('#^/$#', $url, $params)) {
        return include 'view/home.php';
    } elseif (preg_match('#^/tutor/(?<id>\d+)$#', $url, $params)) {
        return include 'view/tutor/show.php';
    } elseif (preg_match('#^/register$#', $url, $params)) {
        return include 'view/register.php';
    } elseif (preg_match('#^/login$#', $url, $params)) {
        return include 'view/login.php';
    } elseif (preg_match('#^/tutor-profile$#', $url, $params)) {
        return include 'view/tutor-profile.php';
    } elseif (preg_match('#^/logout$#', $url, $params)) {
        return include 'view/logout.php';
    } elseif (preg_match('#^/home$#', $url, $params)) {
        return include 'view/home.php';
    } else {
        http_response_code(404);
        return include 'view/page_404.php';
    }
}

function renderLayout($page)
{
    $layout = file_get_contents('layout.php');
    $layout = str_replace('{{ title }}', $page['title'], $layout);
    $layout = str_replace('{{ content }}', $page['content'], $layout);

    return $layout;
}

function trimArray($arr) {
    $newArray = [];
    
    foreach ($arr as $key=>$elem) {
        
        $newArray[$key] = trim($elem);
       
    }
    return $newArray;
}


function safeOutput($line) {
    $line = htmlspecialchars($line, ENT_QUOTES);
return $line;
}


