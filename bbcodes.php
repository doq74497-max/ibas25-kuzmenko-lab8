<?php
// функция обрабатывающая bb коды
// [p] [/p] => <p> </p>
// [b] [/b] => <b> </b>
// [i] [/i] => <i> </i>
// [u] [/u] => <u> </u>
// [img]url[/img] => <img src = url>
// [url=url]текст[/url] => <a href = url>текст</a>
// [url]url[/url] => <a href = url> url </a>
// [br] => <br>
// [bl] => пять пробелов (красная строка)
if(!function_exists('parse_bb_codes')) {
  function parse_bb_codes($var) {
    $search = array(
      '/\[p\](.*?)\[\/p\]/is',
      '/\[b\](.*?)\[\/b\]/is',
      '/\[i\](.*?)\[\/i\]/is',
      '/\[u\](.*?)\[\/u\]/is',
      '/\[img\](.*?)\[\/img\]/is',
      '/\[url\=(.*?)\](.*?)\[\/url\]/is',
      '/\[url\](.*?)\[\/url\]/is',
      '/\[br\]/',
      '/\[bl\]/'
    );

    $replace = array(
      '<p>$1</p>',
      '<strong>$1</strong>',
      '<em>$1</em>',
      '<u>$1</u>',
      '<img src="$1" alt="" />',
      '<a href="$1">$2</a>',
      '<a href="$1">$1</a>',
      '<br>',
      '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'
    );

    return preg_replace($search, $replace, $var);
  }
}
?>
