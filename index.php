<?php
  // начинаем работу с сессиями
  session_start();

  include "users.php";
  include "bbcodes.php";

  // загрузка XML: simplexml_load_file или резервный разбор файла
  function load_site_xml($file) {
    if(function_exists('simplexml_load_file')) {
      return simplexml_load_file($file);
    }

    if(!is_readable($file)) {
      return false;
    }

    $xml = file_get_contents($file);
    if($xml === false) {
      return false;
    }

    $root = new stdClass();
    $root->data = array();
    $tags = array('header', 'description', 'date', 'shorttext', 'text', 'addurl');

    if(preg_match_all('/<data>(.*?)<\/data>/is', $xml, $blocks)) {
      foreach($blocks[1] as $block) {
        $item = new stdClass();
        foreach($tags as $tag) {
          $item->$tag = '';
          if(preg_match('/<' . $tag . '>(.*?)<\/' . $tag . '>/is', $block, $match)) {
            $item->$tag = trim($match[1]);
          }
        }
        $root->data[] = $item;
      }
    }

    if(preg_match('/<datacount>(\d+)<\/datacount>/', $xml, $match)) {
      $root->datacount = array($match[1]);
    } else {
      $root->datacount = array(count($root->data));
    }

    return $root;
  }

  $action = isset($_GET['action']) ? $_GET['action'] : 'none';

  // обработка события выход с сайта
  if($action == "exit") {
    session_unset();
  }

  // авторизация
  if(!isset($_SESSION["autorized"]) && isset($_POST['login']) && isset($_POST['pwd'])) {
    $login = $_POST['login'];
    $pwd = $_POST['pwd'];

    if(isset($users[$login]) && $pwd == $users[$login]['password']) {
      $_SESSION["autorized"] = true;
      $_SESSION["user"] = $login;
      $_SESSION["email"] = $users[$login]['email'];
    }
  }
?>

<html>
<head>
  <meta http-equiv="content-type" content="text/html; charset=utf-8">
  <title>Мой первый простой сайт</title>
  <link rel="stylesheet" type="text/css" href="styles/style.css">
</head>

<body>
  <div id="main">
    <div id="header">
       <?php include "header.php"; ?>
    </div>

    <div id="content">
      <div id="left">
        <?php include "navigation.php"; ?>
        <?php include "links.php"; ?>
        <?php include "autorization.php"; ?>
      </div>

      <div id="right">
      <?php

        // получаем данные о том какая страница/новость запрошены
        $p = isset($_GET['page']) ? $_GET['page'] : 0;
        $news = isset($_GET['news']) ? $_GET['news'] : 0;

        // проверка параметров
        if(!is_numeric($p) || $p === '')
          $p = 0;
        if(!is_numeric($news) || $news === '')
          $news = 0;

        $p = (int)$p;
        $news = (int)$news;

        $authorized = isset($_SESSION["autorized"]) && $_SESSION["autorized"] == true;
        $isMainPage = ($p == 0 && $news == 0);

        // все страницы, кроме главной, доступны только авторизованным пользователям
        if(!$isMainPage && !$authorized) {
          include "error.php";
        }
        else {
          // загрузка xml файла с данными
          switch($p) {
            case 1:
              $s = load_site_xml('data/news.xml');
              break;
            case 2:
              $s = load_site_xml('data/contacts.xml');
              break;
            default:
              if($news == 0)
                $s = load_site_xml('data/main.xml');
              else
                $s = load_site_xml('data/news.xml');
          }

          if($s === false) {
            echo '<p>Ошибка загрузки XML-файла. Убедитесь, что включено расширение PHP SimpleXML.</p>';
          }
          else if($isMainPage) {
            // вывод главной страницы
            for($i = 0; $i < (int)$s->datacount[0]; $i++) {
              echo "<h2>".htmlspecialchars((string)$s->data[$i]->header, ENT_QUOTES, 'UTF-8')."</h2>";
              echo parse_bb_codes((string)$s->data[$i]->text);
            }
          }
          else if(($p == 1) && ($news == 0)) {
            // вывод перечня новостей
            for($i = 0; $i < (int)$s->datacount[0]; $i++) {
              echo "<h2>".htmlspecialchars((string)$s->data[$i]->header, ENT_QUOTES, 'UTF-8')."</h2>";
              echo "<h4>".htmlspecialchars((string)$s->data[$i]->date, ENT_QUOTES, 'UTF-8')."</h4>";
              echo parse_bb_codes((string)$s->data[$i]->shorttext);
              echo parse_bb_codes((string)$s->data[$i]->addurl);
            }
          }
          else if(($p == 0) && ($news != 0)) {
            // вывод новости
            $idx = $news - 1;
            if(isset($s->data[$idx])) {
              echo "<h2>".htmlspecialchars((string)$s->data[$idx]->header, ENT_QUOTES, 'UTF-8')."</h2>";
              echo "<h4>".htmlspecialchars((string)$s->data[$idx]->date, ENT_QUOTES, 'UTF-8')."</h4>";
              echo parse_bb_codes((string)$s->data[$idx]->text);
            } else {
              include "error.php";
            }
          }
          else if(($p == 2) && ($news == 0)) {
            // вывод страницы контактов
            for($i = 0; $i < (int)$s->datacount[0]; $i++) {
              echo "<h2>".htmlspecialchars((string)$s->data[$i]->header, ENT_QUOTES, 'UTF-8')."</h2>";
              echo parse_bb_codes((string)$s->data[$i]->text);
            }
          }
          else {
            include "error.php";
          }
        }

      ?>

      </div>

      <div style="clear: both;"></div>
      <div id="footer">
        <?php include "footer.php"; ?>
      </div>
    </div>
  </div>
</body>
</html>
