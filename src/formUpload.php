<?php 
require_once("header.php"); 

if (!isset($_SESSION['id'])) {
    header("Location: formLogin.php?err=" . urlencode("Precisas de iniciar sessão para partilhar receitas."));
    exit;
}
?>

<div class="main-container" style="display: block;">
    <div class="upload-wrapper">
        <h2>Submeter Conteúdo (Batch Upload)</h2>

        <?php if (isset($_GET['err'])): ?>
            <div class='alert' style="background: #fadbd8; color: #c0392b; padding: 10px; border-radius: 4px; margin-bottom: 20px;">
                <?= htmlspecialchars($_GET['err']) ?>
            </div>
        <?php endif; ?>

        <form action="processUpload.php" method="POST" enctype="multipart/form-data">
            
            <div class="drop-zone" onclick="document.getElementById('fileInput').click()" style="border: 2px dashed #dbdbdb; padding: 40px; text-align: center; border-radius: 8px; cursor: pointer; background: #fafafa; transition: 0.3s; margin-bottom: 20px;">
                <div class="drop-zone-icon" style="font-size: 40px; margin-bottom: 10px;">☁️</div>
                <p><strong>Clica para selecionar ficheiro(s)</strong></p>
                <p style="font-size: 12px; color: #888; margin-top: 5px;">Podes selecionar várias imagens ou vídeos ao mesmo tempo!</p>
                
                <input type="file" name="media_file[]" id="fileInput" style="display: none;" multiple required>
                
                <p id="file-count" style="margin-top: 15px; font-weight: bold; color: #0095f6; display: none;"></p>
            </div>

            <div class="upload-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                
                <div class="form-column">
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Título do Prato</label>
                        <input type="text" name="title" placeholder="Ex: Sushi Tradicional" required style="width: 100%; padding: 10px; border: 1px solid #dbdbdb; border-radius: 4px;">
                    </div>

                    <div class="form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Categoria / Tipo de Comida</label>
                        <select name="category" required style="width: 100%; padding: 10px; border: 1px solid #dbdbdb; border-radius: 4px;">
                            <option value="">Seleciona uma opção...</option>
                            <option value="Sushi">Sushi</option>
                            <option value="Hamburgueres">Hambúrgueres</option>
                            <option value="Asiatica">Asiática</option>
                            <option value="Sobremesas">Sobremesas</option>
                            <option value="Vegetariano">Vegetariano</option>
                        </select>
                    </div>
                </div>

                <div class="form-column">
                    <div class="form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Tags (separadas por vírgula)</label>
                        <input type="text" name="tags" placeholder="Ex: #doce, #saudavel" style="width: 100%; padding: 10px; border: 1px solid #dbdbdb; border-radius: 4px;">
                    </div>

                    <div class="form-group" style="margin-bottom: 15px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 5px;">Descrição e Ingredientes</label>
                        <textarea name="description" placeholder="Conta um pouco sobre este prato..." required style="width: 100%; padding: 10px; border: 1px solid #dbdbdb; border-radius: 4px; height: 100px; resize: vertical;"></textarea>
                    </div>
                </div>

            </div>

            <div class="form-group" style="margin-top: 15px;">
                <label style="display: block; font-weight: 600; margin-bottom: 5px;">Visibilidade da Publicação</label>
                <div class="visibility-options" style="display: flex; gap: 20px;">
                    <label style="cursor: pointer;">
                        <input type="radio" name="visibility" value="public" checked> 🌍 Público
                    </label>
                    <label style="cursor: pointer;">
                        <input type="radio" name="visibility" value="private"> 🔒 Privado
                    </label>
                </div>
            </div>

            <button type="submit" class="btn-dark btn-full" style="width: 100%; padding: 12px; margin-top: 30px; border-radius: 4px; border: none; background: #262626; color: white; font-weight: bold; cursor: pointer;">PUBLICAR</button>
        </form>
    </div>
</div>

<script>

    document.getElementById('fileInput').addEventListener('change', function(e) {
        const count = e.target.files.length;
        const msg = document.getElementById('file-count');
        if (count > 0) {
            msg.style.display = 'block';
            msg.textContent = count === 1 ? '1 ficheiro selecionado' : count + ' ficheiros selecionados';
        } else {
            msg.style.display = 'none';
        }
    });
</script>

</body>
</html>