<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/layout.php';
use App\{Auth, DB, Csrf, Log};
Auth::require();
$db=$db=DB::get();$u=Auth::user();$msg=$err='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    Csrf::verify();
    $atual=trim($_POST['senha_atual']??'');$nova=trim($_POST['nova_senha']??'');$conf=trim($_POST['confirma']??'');
    $row=$db->prepare('SELECT senha FROM usuarios WHERE id=?');$row->execute([$u['id']]);$row=$row->fetch();
    if(!password_verify($atual,$row['senha'])){$err='Senha atual incorreta.';}
    elseif($nova!==$conf){$err='As novas senhas não coincidem.';}
    elseif(strlen($nova)<8){$err='A nova senha deve ter pelo menos 8 caracteres.';}
    else{
        $db->prepare('UPDATE usuarios SET senha=? WHERE id=?')->execute([password_hash($nova,PASSWORD_DEFAULT),$u['id']]);
        Log::add('Alteração de Senha','Usuário alterou sua senha');$msg='Senha alterada com sucesso!';
    }
}
pageHead('Alterar Senha');
?>
<body><div class="container-fluid"><div class="row">
<?php sidebar('perfil'); ?>
<div class="col-md-10 p-4 d-flex flex-column align-items-center justify-content-center" style="min-height:80vh;">
    <div style="width:100%;max-width:440px;">
        <h4 class="fw-bold mb-4"><i class="bi bi-key me-2"></i>Alterar Senha</h4>
        <?php flash('success',$msg);flash('danger',$err); ?>
        <div class="card p-4">
            <form method="POST">
                <?=Csrf::field()?>
                <div class="mb-3"><label class="form-label fw-semibold">Senha Atual</label>
                    <div class="input-group">
                    <input type="password" name="senha_atual" id="pw-atual" class="form-control" required>
                    <button type="button" class="btn btn-outline-secondary" data-toggle-senha="pw-atual" tabindex="-1"><i class="bi bi-eye"></i></button>
                </div></div>
                <hr>
                <div class="mb-3"><label class="form-label fw-semibold">Nova Senha</label>
                    <div class="input-group">
                    <input type="password" name="nova_senha" id="pw-nova" class="form-control" required minlength="8">
                    <button type="button" class="btn btn-outline-secondary" data-toggle-senha="pw-nova" tabindex="-1"><i class="bi bi-eye"></i></button>
                </div>
                    <small class="text-muted">Mínimo 8 caracteres</small></div>
                <div class="mb-4"><label class="form-label fw-semibold">Confirmar Nova Senha</label>
                    <div class="input-group">
                    <input type="password" name="confirma" id="pw-conf" class="form-control" required minlength="8">
                    <button type="button" class="btn btn-outline-secondary" data-toggle-senha="pw-conf" tabindex="-1"><i class="bi bi-eye"></i></button>
                </div></div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-lock me-2"></i>Atualizar Senha</button>
            </form>
        </div>
    </div>
    <footer class="text-center mt-5 py-3">
        <p class="mb-0">Bahiafarma · v1.0 · © COTIC 2026</p>
    </footer>
</div></div></div>
<?php pageScripts(); ?>
