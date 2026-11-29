<?php
session_start();
session_destroy();
header('Location: /AutoSupply/pages/login.html');
exit;
