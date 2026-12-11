<?php
$conn = pg_connect("host=localhost port=5432 dbname=brgy_link user=postgres password=password");
if (!$conn) {
    die("Connection failed.");
}
