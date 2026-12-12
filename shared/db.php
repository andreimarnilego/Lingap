<?php
$conn = pg_connect("host=localhost port=5432 dbname=lingap_db user=postgres password=password");
if (!$conn) {
    die("Connection failed.");
}
