<?php
  $conn = new mysqli("localhost:3309","root","","pharmacy_db");

   if($conn->connect_error){
    die("DB connection failed" . $conn->connect_error);
  }else{
    // echo("DB connection successful");
  }

?>