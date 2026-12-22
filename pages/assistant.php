<?php
// pages/assistant.php — interface conversationnelle de l'agent IA (Sprint 3)
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/agent_token.php';
require_once '../includes/agent_intent.php';

if (!isLoggedIn()) { redirect('login.php'); }

$db = new Database();
$conn = $db->getConnection();

// Générer un jeton signé pour cette session
$token = agent_token_create($_SESSION['user_id'], getEntrepriseId(), currentRole($conn));
$suggestions = agent_suggestions();

// Charger les conversations récentes
$st = $conn->prepare("SELECT id, titre, created_at FROM conversations WHERE entreprise_id=:e AND user_id=:u ORDER BY updated_at DESC LIMIT 10");
$st->execute([':e'=>getEntrepriseId(), ':u'=>$_SESSION['user_id']]);
$conversations = $st->fetchAll(PDO::FETCH_ASSOC);

// Charger les messages de la conversation courante
$convId = (int)($_GET['conv'] ?? 0);
$messages = [];
if ($convId) {
    $st = $conn->prepare("SELECT role, contenu, outils_utilises, periode, filtres, created_at FROM messages
                          WHERE conversation_id=:c AND conversation_id IN (SELECT id FROM conversations WHERE entreprise_id=:e)
                          ORDER BY id");
    $st->execute([':c'=>$convId, ':e'=>getEntrepriseId()]);
    $messages = $st->fetchAll(PDO::FETCH_ASSOC);
}

include '../includes/header.php';
?>

<div class="page-head">
    <div class="page-head-icon ia"><i class="fas fa-robot"></i></div>
    <div>
        <h1>Assistant IA</h1>
        <p><i class="fas fa-building"></i> <?php echo htmlspecialchars(getEntrepriseNom()); ?> <span class="dot-sep">•</span> interrogez vos finances en langage naturel</p>
    </div>
</div>

<div class="alert alert-info assistant-note">
    <i class="fas fa-shield-alt"></i> L'agent utilise uniquement les données de <strong>votre entreprise</strong>. Les chiffres proviennent des outils de lecture ; aucune action d'écriture n'est effectuée sans votre confirmation explicite.
</div>

<div class="assistant-layout">
    <!-- Colonne gauche : conversations -->
    <aside class="conv-sidebar">
        <button class="btn btn-primary btn-block" id="btnNouvelleConv"><i class="fas fa-plus"></i> Nouvelle conversation</button>
        <h3><i class="fas fa-history"></i> Historique</h3>
        <ul class="conv-list" id="convList">
            <?php foreach ($conversations as $c): ?>
            <li>
                <a href="assistant.php?conv=<?php echo $c['id']; ?>" class="<?php echo $c['id']==$convId?'active':''; ?>">
                    <i class="fas fa-comment"></i>
                    <span><?php echo htmlspecialchars(mb_substr($c['titre'],0,32)); ?></span>
                    <small><?php echo date('d/m', strtotime($c['created_at'])); ?></small>
                </a>
            </li>
            <?php endforeach; ?>
            <?php if (empty($conversations)): ?><li class="conv-empty">Aucune conversation</li><?php endif; ?>
        </ul>
    </aside>

    <!-- Colonne droite : chat -->
    <div class="chat-panel">
        <div class="chat-messages" id="chatMessages">
            <?php if (empty($messages)): ?>
            <div class="chat-empty">
                <div class="chat-empty-icon"><i class="fas fa-robot"></i></div>
                <h2>Bonjour, je suis votre assistant financier 👋</h2>
                <p>Posiez-moi une question sur vos factures, dépenses, revenus ou échéances. Je répondrai avec les chiffres de votre entreprise.</p>
                <div class="suggestions">
                    <?php foreach ($suggestions as $s): ?>
                    <button class="suggestion" onclick="poserQuestion(this.textContent)"><?php echo htmlspecialchars($s); ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                <div class="chat-msg <?php echo $m['role']; ?>">
                    <div class="msg-avatar"><i class="fas fa-<?php echo $m['role']=='user'?'user':'robot'; ?>"></i></div>
                    <div class="msg-body">
                        <div class="msg-text"><?php echo nl2br(htmlspecialchars($m['contenu'])); ?></div>
                        <?php if (!empty($m['outils_utilises'])): ?>
                        <div class="msg-tools"><i class="fas fa-wrench"></i> Outils : <?php echo htmlspecialchars($m['outils_utilises']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Actions en attente de confirmation -->
        <div id="pendingActions"></div>

        <form class="chat-input" id="chatForm" onsubmit="return envoyer(event)">
            <input type="hidden" id="agentToken" value="<?php echo htmlspecialchars($token); ?>">
            <input type="hidden" id="convId" value="<?php echo $convId; ?>">
            <input type="text" id="questionInput" placeholder="Ex : Quel est mon chiffre d'affaires ce mois ?" autocomplete="off" required>
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Envoyer</button>
        </form>
        <div class="chat-mention"><i class="fas fa-info-circle"></i> Réponses générées par IA à partir des outils de votre entreprise.</div>
    </div>
</div>

<script>
const token = document.getElementById('agentToken').value;

document.getElementById('btnNouvelleConv').addEventListener('click', () => { window.location.href = 'assistant.php'; });

function poserQuestion(q) {
    document.getElementById('questionInput').value = q;
    document.getElementById('chatForm').requestSubmit();
}

function escapeHtml(s){ const d=document.createElement('div'); d.textContent=s; return d.innerHTML; }

async function envoyer(e) {
    e.preventDefault();
    const input = document.getElementById('questionInput');
    const question = input.value.trim();
    if (!question) return false;
    input.value = '';

    const box = document.getElementById('chatMessages');
    const empty = box.querySelector('.chat-empty');
    if (empty) empty.remove();

    // message utilisateur
    box.insertAdjacentHTML('beforeend',
        '<div class="chat-msg user"><div class="msg-avatar"><i class="fas fa-user"></i></div><div class="msg-body"><div class="msg-text">'+escapeHtml(question)+'</div></div></div>');

    // indicateur de chargement
    const loaderId = 'loader_' + Date.now();
    box.insertAdjacentHTML('beforeend',
        '<div class="chat-msg assistant" id="'+loaderId+'"><div class="msg-avatar"><i class="fas fa-robot"></i></div><div class="msg-body"><div class="msg-text"><i class="fas fa-spinner fa-spin"></i> L’agent réfléchit…</div></div></div>');
    box.scrollTop = box.scrollHeight;

    try {
        const fd = new FormData();
        fd.append('token', token);
        fd.append('question', question);
        fd.append('conversation_id', document.getElementById('convId').value);
        const res = await fetch('../api/agent.php', { method:'POST', body: fd });
        const data = await res.json();
        document.getElementById(loaderId)?.remove();

        if (!data.ok) {
            box.insertAdjacentHTML('beforeend', '<div class="alert alert-danger">'+escapeHtml(data.error)+'</div>');
        } else {
            document.getElementById('convId').value = data.conversation_id;
            let html = '<div class="chat-msg assistant"><div class="msg-avatar"><i class="fas fa-robot"></i></div><div class="msg-body"><div class="msg-text">'+escapeHtml(data.texte).replace(/\n/g,'<br>')+'</div>';
            if (data.outils && data.outils.length) html += '<div class="msg-tools"><i class="fas fa-wrench"></i> Outils : '+escapeHtml(data.outils.join(', '))+'</div>';
            if (data.periode) html += '<div class="msg-tools"><i class="fas fa-calendar"></i> Période : '+escapeHtml(data.periode)+'</div>';
            if (data.mention) html += '<div class="msg-tools"><i class="fas fa-robot"></i> '+escapeHtml(data.mention)+'</div>';
            html += '</div></div>';
            box.insertAdjacentHTML('beforeend', html);

            // cartes d'actions en attente
            const pa = document.getElementById('pendingActions');
            pa.innerHTML = '';
            (data.actions || []).forEach(a => {
                pa.insertAdjacentHTML('beforeend',
                  '<div class="action-card" id="action_'+a.id+'">'+
                  '<h4><i class="fas fa-exclamation-triangle"></i> Action proposée par l’agent</h4>'+
                  '<p>'+escapeHtml(a.description)+'</p>'+
                  '<div class="action-buttons">'+
                  '<button class="btn btn-success btn-sm" onclick="confirmer('+a.id+')"><i class="fas fa-check"></i> Confirmer</button>'+
                  '<button class="btn btn-danger btn-sm" onclick="refuser('+a.id+')"><i class="fas fa-times"></i> Refuser</button>'+
                  '</div></div>');
            });
        }
        box.scrollTop = box.scrollHeight;
    } catch (err) {
        document.getElementById(loaderId)?.remove();
        box.insertAdjacentHTML('beforeend', '<div class="alert alert-danger">Service IA indisponible. Réessayez plus tard.</div>');
    }
    return false;
}

async function traiterAction(id, decision) {
    const fd = new FormData();
    fd.append('action_id', id);
    fd.append('decision', decision);
    const res = await fetch('../api/agent_action.php', { method:'POST', body: fd });
    const data = await res.json();
    const card = document.getElementById('action_' + id);
    if (card) {
        card.innerHTML = '<p><i class="fas fa-'+(data.ok?'check-circle':'times-circle')+'"></i> '+escapeHtml(data.message || data.error || 'Traitée')+'</p>';
    }
}
function confirmer(id){ traiterAction(id,'confirmer'); }
function refuser(id){ traiterAction(id,'refuser'); }
</script>

<?php include '../includes/footer.php'; ?>
