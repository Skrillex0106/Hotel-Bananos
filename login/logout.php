<?php
session_start();
session_destroy(); // Borra toda la memoria de la sesión
header("Location: ../index.php");
exit();