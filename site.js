(function () {
  var users = null;

  function parseBBCodes(text) {
    if (!text) return '';
    var s = String(text).replace(/index\.php/g, 'index.html');
    var rules = [
      [/\[p\](.*?)\[\/p\]/gis, '<p>$1</p>'],
      [/\[b\](.*?)\[\/b\]/gis, '<strong>$1</strong>'],
      [/\[i\](.*?)\[\/i\]/gis, '<em>$1</em>'],
      [/\[u\](.*?)\[\/u\]/gis, '<u>$1</u>'],
      [/\[img\](.*?)\[\/img\]/gis, '<img src="$1" alt="" />'],
      [/\[url=(.*?)\](.*?)\[\/url\]/gis, '<a href="$1">$2</a>'],
      [/\[url\](.*?)\[\/url\]/gis, '<a href="$1">$1</a>'],
      [/\[br\]/g, '<br>'],
      [/\[bl\]/g, '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;']
    ];
    rules.forEach(function (rule) {
      s = s.replace(rule[0], rule[1]);
    });
    return s;
  }

  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  async function loadSiteXml(file) {
    var res = await fetch(file);
    if (!res.ok) throw new Error('XML load failed: ' + file);
    var xml = await res.text();
    var doc = new DOMParser().parseFromString(xml, 'text/xml');
    if (doc.querySelector('parsererror')) throw new Error('XML parse failed: ' + file);
    var datacount = parseInt(doc.querySelector('datacount')?.textContent || '0', 10);
    var data = Array.prototype.map.call(doc.querySelectorAll('data'), function (node) {
      function tag(name) {
        var el = node.querySelector(name);
        return el ? el.textContent.trim() : '';
      }
      return {
        header: tag('header'),
        description: tag('description'),
        date: tag('date'),
        shorttext: tag('shorttext'),
        text: tag('text'),
        addurl: tag('addurl')
      };
    });
    return { datacount: datacount, data: data };
  }

  function isAuthorized() {
    return sessionStorage.getItem('autorized') === 'true';
  }

  function setAuthorized(login, email) {
    sessionStorage.setItem('autorized', 'true');
    sessionStorage.setItem('user', login);
    sessionStorage.setItem('email', email || '');
  }

  function clearAuth() {
    sessionStorage.removeItem('autorized');
    sessionStorage.removeItem('user');
    sessionStorage.removeItem('email');
  }

  function renderAuth() {
    var panel = document.getElementById('auth-panel');
    if (!panel) return;
    if (!isAuthorized()) {
      panel.innerHTML =
        '<h2>Вход</h2>' +
        '<form id="login-form" method="post">' +
        'Пользователь:<div align="right"><input name="login" type="text"></div>' +
        'Пароль:<div align="right"><input name="pwd" type="password"></div>' +
        '<div align="right"><input type="submit" value="Войти"></div>' +
        '</form>';
      document.getElementById('login-form').addEventListener('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(e.target);
        var login = fd.get('login');
        var pwd = fd.get('pwd');
        if (users && users[login] && users[login].password === pwd) {
          setAuthorized(login, users[login].email);
          location.href = 'index.html';
        } else {
          alert('Неверный логин или пароль');
        }
      });
    } else {
      var user = sessionStorage.getItem('user') || '';
      var email = sessionStorage.getItem('email') || '';
      panel.innerHTML =
        '<h2>Пользователь:</h2>' +
        '<p align="center">' + escHtml(user) + '</p>' +
        (email ? '<p align="center">E-mail: ' + escHtml(email) + '</p>' : '') +
        '<div align="center"><a href="index.html?action=exit">Выйти</a></div>';
    }
  }

  function showError(right) {
    right.innerHTML =
      '<p>Доступ разрешен только авторизованным пользователям. Авторизируйтесь на сайте</p>';
  }

  async function renderContent() {
    var params = new URLSearchParams(location.search);
    var action = params.get('action') || 'none';
    if (action === 'exit') {
      clearAuth();
      location.href = 'index.html';
      return;
    }

    var p = parseInt(params.get('page') || '0', 10);
    var news = parseInt(params.get('news') || '0', 10);
    if (isNaN(p)) p = 0;
    if (isNaN(news)) news = 0;

    var right = document.getElementById('right');
    var authorized = isAuthorized();
    var isMainPage = p === 0 && news === 0;

    renderAuth();

    if (!isMainPage && !authorized) {
      showError(right);
      return;
    }

    var xmlFile = 'data/main.xml';
    if (p === 1) xmlFile = 'data/news.xml';
    else if (p === 2) xmlFile = 'data/contacts.xml';
    else if (news !== 0) xmlFile = 'data/news.xml';

    try {
      var s = await loadSiteXml(xmlFile);
    } catch (err) {
      right.innerHTML =
        '<p>Ошибка загрузки XML-файла. ' + escHtml(err.message) + '</p>';
      return;
    }

    var html = '';

    if (isMainPage) {
      for (var i = 0; i < s.datacount; i++) {
        html += '<h2>' + escHtml(s.data[i].header) + '</h2>';
        html += parseBBCodes(s.data[i].text);
      }
    } else if (p === 1 && news === 0) {
      for (var j = 0; j < s.datacount; j++) {
        html += '<h2>' + escHtml(s.data[j].header) + '</h2>';
        html += '<h4>' + escHtml(s.data[j].date) + '</h4>';
        html += parseBBCodes(s.data[j].shorttext);
        html += parseBBCodes(s.data[j].addurl);
      }
    } else if (p === 0 && news !== 0) {
      var idx = news - 1;
      if (s.data[idx]) {
        html += '<h2>' + escHtml(s.data[idx].header) + '</h2>';
        html += '<h4>' + escHtml(s.data[idx].date) + '</h4>';
        html += parseBBCodes(s.data[idx].text);
      } else {
        showError(right);
        return;
      }
    } else if (p === 2 && news === 0) {
      for (var k = 0; k < s.datacount; k++) {
        html += '<h2>' + escHtml(s.data[k].header) + '</h2>';
        html += parseBBCodes(s.data[k].text);
      }
    } else {
      showError(right);
      return;
    }

    right.innerHTML = html;
  }

  fetch('users.json')
    .then(function (r) {
      return r.json();
    })
    .then(function (data) {
      users = data;
      return renderContent();
    })
    .catch(function () {
      users = {};
      return renderContent();
    });
})();
