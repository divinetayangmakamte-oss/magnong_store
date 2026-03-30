<?php 

    function getDatabaseConnection(){
        $local="localhost";
        $user="root";
        $password="";
        $database="magnong_store";

        $conn = mysqli_connect($local, $user, $password, $database);

        if (!$conn) {
            die('Erreur de connexion à la base de données.');
        }
        return $conn;
    } 

    /*
     Redirection vers une page
    */
    function redirection($url){
        header("Location: $url");
    }
?>