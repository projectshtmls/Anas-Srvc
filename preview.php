<?php require_once 'config.php';require_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$_SESSION['as_visitor']=can_preview()?1:0;if(!$_SESSION['as_visitor'])unset($_SESSION['as_visitor']);}
$b=$_POST['back']??'';$ok=preg_match('~^/[^\s]*$~',$b)&&strpos($b,'//')!==0;redirect($ok?$b:'index.php');
