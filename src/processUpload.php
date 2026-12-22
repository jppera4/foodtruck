<?php
require_once("lib/db.php");
require_once("lib/lib.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['id'])) {
    header("Location: formLogin.php?err=" . urlencode("Sessão expirada."));
    exit;
}

$userId = $_SESSION['id'];
$title = filter_input(INPUT_POST, 'title', FILTER_UNSAFE_RAW);
$category = filter_input(INPUT_POST, 'category', FILTER_UNSAFE_RAW);
$tags = filter_input(INPUT_POST, 'tags', FILTER_UNSAFE_RAW);
$description = filter_input(INPUT_POST, 'description', FILTER_UNSAFE_RAW);
$visibility = filter_input(INPUT_POST, 'visibility', FILTER_UNSAFE_RAW);

if (!$title || !$category || !$description) {
    header("Location: formUpload.php?err=" . urlencode("Preenche os campos obrigatórios."));
    exit;
}

$dbVisibilidade = ($visibility === 'private') ? 'privado' : 'publico';

if (isset($_FILES['media_file'])) {
    
    $fileCount = count($_FILES['media_file']['name']);
    $successCount = 0;
    
    dbConnect(ConfigFile);

    for ($i = 0; $i < $fileCount; $i++) {
        
        if ($_FILES['media_file']['error'][$i] === UPLOAD_ERR_OK) {
            
            $fileTmpPath = $_FILES['media_file']['tmp_name'][$i];
            $fileName = $_FILES['media_file']['name'][$i];
            $fileSize = $_FILES['media_file']['size'][$i];
            $fileNameCmps = explode(".", $fileName);
            $fileExtension = strtolower(end($fileNameCmps));
            
            $tipoMedia = ($fileExtension === 'mp4') ? 'video' : (($fileExtension === 'mp3') ? 'audio' : 'imagem');
            $allowed = array('jpg', 'jpeg', 'png', 'gif', 'mp4', 'mp3');

            if (in_array($fileExtension, $allowed)) {
                $newFileName = md5(time() . rand(0, 9999) . $fileName) . '.' . $fileExtension;
                $dest_path = 'uploads/' . $newFileName;

                if(move_uploaded_file($fileTmpPath, $dest_path)) {
                    $sqlPub = "INSERT INTO `ft_publicacao` (`idUser`, `titulo`, `descricao`, `tipo_comida`, `tipo_media`, `visibilidade`) 
                               VALUES ('$userId', '" . mysqli_real_escape_string($ligacao, $title) . "', 
                                       '" . mysqli_real_escape_string($ligacao, $description) . "', 
                                       '" . mysqli_real_escape_string($ligacao, $category) . "', 
                                       '$tipoMedia', '$dbVisibilidade')";
                    
                    if (mysqli_query($ligacao, $sqlPub)) {
                        $idPublicacao = mysqli_insert_id($ligacao);
                        $sqlObj = "INSERT INTO `ft_objecto_media` (`id_publicacao`, `url_ficheiro`, `formato_arquivo`, `tamanho_arquivo`) 
                                   VALUES ('$idPublicacao', '$dest_path', '$fileExtension', '$fileSize')";
                        mysqli_query($ligacao, $sqlObj);

                        if (!empty($tags)) {
                            $sqlMeta = "INSERT INTO `ft_metainformacao` (`id_publicacao`, `tags_pesquisa`) 
                                        VALUES ('$idPublicacao', '" . mysqli_real_escape_string($ligacao, $tags) . "')";
                            mysqli_query($ligacao, $sqlMeta);
                        }
                        
                        $successCount++;
                    }
                }
            }
        }
    }
    
    dbDisconnect();
    
    // Feedback final
    if ($successCount > 0) {
        header("Location: index.php?msg=" . urlencode("$successCount ficheiros publicados em Batch com sucesso!"));
    } else {
        header("Location: formUpload.php?err=" . urlencode("Nenhum ficheiro suportado foi encontrado."));
    }
    exit;
} else {
    header("Location: formUpload.php?err=" . urlencode("Por favor seleciona um ficheiro."));
    exit;
}
?>