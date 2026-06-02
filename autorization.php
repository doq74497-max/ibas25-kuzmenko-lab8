 <?php if(!isset($_SESSION["autorized"]) || $_SESSION["autorized"] != true) { ?>
   <h2>Вход</h2>
   <form method="post">
   Пользователь:
   <div align="right"><input name="login" type="text"></div>
   Пароль:
   <div align="right"><input name="pwd" type="password"></div>
   <div align="right"><input name="ok" type="submit" value="Войти"></div>
   </form>
 <?php }
   else {
?>
<h2>Пользователь:</h2>
<p align="center">
<?php echo htmlspecialchars($_SESSION["user"], ENT_QUOTES, 'UTF-8'); ?>
</p>
<?php if (!empty($_SESSION["email"])) { ?>
<p align="center">E-mail: <?php echo htmlspecialchars($_SESSION["email"], ENT_QUOTES, 'UTF-8'); ?></p>
<?php } ?>
<div align="center"><a href="index.php?action=exit">Выйти</a></div>
   <?php } ?>
