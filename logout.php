<?php
session_start();
session_unset();
session_destroy();
header('Location: /?loggedout=1');
exit;
