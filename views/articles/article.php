<?php
$connecte           = isConnected();
$aimeArticle        = !empty($aimeArticle);
$commentairesAimes  = $commentairesAimes ?? [];
?>
<div class="max-w-3xl mx-auto my-8 px-4">

    <?php if (!$publie): ?>
    <p class="mb-6 px-4 py-3 rounded-lg border bg-yellow-50 border-yellow-200 text-sm text-yellow-800">
        Aperçu : cet article n'est pas visible du public (<?= $article['statut'] === 'Publie' ? 'auteur banni' : htmlspecialchars(mb_strtolower($article['statut'] === 'Rejete' ? 'Rejeté' : $article['statut'])) ?>).
    </p>
    <?php endif; ?>

    <!-- Article -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-8 mb-6">
        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs bg-blue-50 text-[#1A237E] border border-blue-100 mb-3">
            <?= htmlspecialchars($article['categorie_nom']) ?>
        </span>
        <h1 class="text-2xl font-bold text-gray-900 mb-2">
            <?= htmlspecialchars($article['titre']) ?>
        </h1>
        <p class="text-sm text-gray-500 mb-6">
            Par <strong><?= htmlspecialchars($article['utilisateur_nom']) ?></strong>
            · <?= date('d/m/Y à H:i', strtotime($article['date_publication'])) ?>
        </p>

        <!-- Image de l'article -->
        <?php if (!empty($article['image'])): ?>
        <div class="couverture mb-6 rounded-xl overflow-hidden border border-gray-100 bg-gray-50">
            <img src="<?= WEBROOT ?>uploads/<?= htmlspecialchars($article['image']) ?>"
                 alt="<?= htmlspecialchars($article['titre']) ?>"
                 onerror="this.onerror=null;this.src='<?= WEBROOT ?>uploads/image-indisponible.svg'"
                 fetchpriority="high"
                 class="w-full max-h-[460px] object-cover">
        </div>
        <?php endif; ?>

        <div data-lecture class="text-gray-700 leading-relaxed whitespace-pre-line break-words"><?= htmlspecialchars(trim($article['contenu'])) ?></div>

        <div class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-between gap-3">
            <!-- J'aime article -->
            <button type="button"
                    class="jaime-btn flex items-center gap-1.5 text-sm font-medium transition <?= $aimeArticle ? 'text-red-500' : 'text-gray-400 hover:text-red-500' ?>"
                    data-type="article"
                    data-id="<?= $article['id_article'] ?>"
                    data-login="<?= $connecte ? '0' : '1' ?>"
                    aria-label="J'aime cet article"
                    onclick="basculerJaime(this)">
                <i class="<?= $aimeArticle ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                <span class="jaime-count"><?= (int)$article['nb_jaimes'] ?></span>
            </button>

            <?php if ($connecte && $publie): ?>
            <form id="form-signaler-art-<?= $article['id_article'] ?>"
                  method="POST"
                  action="<?= path('article', 'signalerArticle') ?>"
                  class="hidden">
                <input type="hidden" name="id_article" value="<?= $article['id_article'] ?>">
            </form>
            <button type="button"
                    onclick="confirmerAction(this)"
                    data-form="form-signaler-art-<?= $article['id_article'] ?>"
                    data-message="Signaler cet article ?"
                    class="text-xs text-gray-400 hover:text-red-500 transition">
                <i class="fa-solid fa-flag"></i> Signaler cet article
            </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($publie): ?>
    <!-- Commentaires -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 mb-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">
            <?= count($commentaires) ?> commentaire(s)
        </h2>

        <?php if (empty($commentaires)): ?>
            <p class="text-sm text-gray-400">Soyez le premier à commenter.</p>
        <?php else: ?>
            <div class="space-y-4">
            <?php foreach ($commentaires as $c): ?>
                <?php
                $isOwner = $connecte && (int)$_SESSION['user']['id_utilisateur'] === (int)$c['id_utilisateur'];
                $aimeCom = in_array((int)$c['id_commentaire'], array_map('intval', $commentairesAimes), true);
                ?>
                <div data-mv="note" class="border-l-4 border-indigo-100 pl-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-700">
                                <?= htmlspecialchars($c['utilisateur_nom']) ?>
                                <span class="font-normal text-gray-400 ml-2">
                                    <?= date('d/m/Y à H:i', strtotime($c['date_commentaire'])) ?>
                                </span>
                            </p>
                            <!-- Texte du commentaire -->
                            <p id="texte-com-<?= $c['id_commentaire'] ?>" class="text-sm text-gray-600 mt-1">
                                <?= htmlspecialchars($c['contenu']) ?>
                            </p>
                            <!-- Formulaire d'édition inline (caché par défaut) -->
                            <div id="edit-form-<?= $c['id_commentaire'] ?>" class="hidden mt-3">
                                <form method="POST" action="<?= path('commentaire', 'modifier')
 ?>">
                                    <input type="hidden" name="id_commentaire" value="<?= $c['id_commentaire'] ?>">
                                    <input type="hidden" name="id_article"     value="<?= $article['id_article'] ?>">
                                    <textarea name="contenu" rows="3" maxlength="2000" required aria-label="Modifier mon commentaire"
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-[#1A237E] outline-none resize-none"><?= htmlspecialchars($c['contenu']) ?></textarea>
                                    <div class="flex gap-2 mt-2 justify-end">
                                        <button type="button"
                                                onclick="toggleEditComment(<?= $c['id_commentaire'] ?>)"
                                                class="px-3 py-1.5 border border-gray-300 text-gray-600 text-xs font-medium rounded-lg hover:bg-gray-50 transition">
                                            Annuler
                                        </button>
                                        <button type="submit"
                                                class="px-3 py-1.5 bg-[#1A237E] text-white text-xs font-medium rounded-lg hover:bg-[#141A5F] transition">
                                            Sauvegarder
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex-shrink-0 flex items-center gap-1.5">
                            <!-- J'aime commentaire -->
                            <button type="button"
                                    class="jaime-btn flex items-center gap-1 text-xs font-medium transition <?= $aimeCom ? 'text-red-500' : 'text-gray-300 hover:text-red-500' ?>"
                                    data-type="commentaire"
                                    data-id="<?= $c['id_commentaire'] ?>"
                                    data-login="<?= $connecte ? '0' : '1' ?>"
                                    aria-label="J'aime ce commentaire"
                                    onclick="basculerJaime(this)">
                                <i class="<?= $aimeCom ? 'fa-solid' : 'fa-regular' ?> fa-heart"></i>
                                <span class="jaime-count"><?= (int)$c['nb_jaimes'] ?></span>
                            </button>

                            <?php if ($isOwner): ?>
                                <!-- Modifier -->
                                <button type="button"
                                        onclick="toggleEditComment(<?= $c['id_commentaire'] ?>)"
                                        title="Modifier mon commentaire"
                                        class="text-xs text-gray-300 hover:text-[#1A237E] transition">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <!-- Supprimer -->
                                <form id="form-supprimer-com-<?= $c['id_commentaire'] ?>"
                                      method="POST"
                                      action="<?= path('commentaire', 'supprimer') ?>"
                                      class="hidden">
                                    <input type="hidden" name="id_commentaire" value="<?= $c['id_commentaire'] ?>">
                                    <input type="hidden" name="id_article"     value="<?= $article['id_article'] ?>">
                                </form>
                                <button type="button"
                                        onclick="confirmerAction(this)"
                                        data-form="form-supprimer-com-<?= $c['id_commentaire'] ?>"
                                        data-message="Supprimer ce commentaire définitivement ?"
                                        title="Supprimer mon commentaire"
                                        class="text-xs text-gray-300 hover:text-red-400 transition">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            <?php elseif ($connecte): ?>
                                <!-- Signaler (autres utilisateurs) -->
                                <form id="form-signaler-com-<?= $c['id_commentaire'] ?>"
                                      method="POST"
                                      action="<?= path('commentaire', 'signalerCommentaire')?>"
                                      class="hidden">
                                    <input type="hidden" name="id_commentaire" value="<?= $c['id_commentaire'] ?>">
                                    <input type="hidden" name="id_article"     value="<?= $article['id_article'] ?>">
                                </form>
                                <button type="button"
                                        onclick="confirmerAction(this)"
                                        data-form="form-signaler-com-<?= $c['id_commentaire'] ?>"
                                        data-message="Signaler ce commentaire ?"
                                        title="Signaler ce commentaire"
                                        class="text-xs text-gray-300 hover:text-red-400 transition">
                                    <i class="fa-solid fa-flag"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Formulaire commentaire -->
    <?php if ($connecte): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Laisser un commentaire</h2>
        <form method="POST" action="<?= path('commentaire', 'ajouter') ?>" class="space-y-4">
            <input type="hidden" name="id_article" value="<?= $article['id_article'] ?>">
            <div>
                <textarea name="contenu" rows="4" maxlength="2000" required placeholder="Votre commentaire..." aria-label="Votre commentaire"
                          class="w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-[#1A237E] outline-none transition resize-none"><?= htmlspecialchars($_POST['contenu'] ?? '') ?></textarea>
                <?php if (isset($errors['contenu'])): ?>
                    <span class="text-red-600 text-xs mt-1 block"><?= $errors['contenu'] ?></span>
                <?php endif; ?>
            </div>
            <div class="text-right">
                <button type="submit"
                        class="px-5 py-2.5 bg-[#1A237E] text-white text-sm font-medium rounded-lg hover:bg-[#141A5F] transition shadow-sm">
                    Publier le commentaire
                </button>
            </div>
        </form>
    </div>
    <?php else: ?>
    <div class="bg-gray-50 rounded-xl border border-gray-200 p-6 text-center">
        <p class="text-sm text-gray-500 mb-3">Vous devez avoir un compte pour commenter ou signaler.</p>
        <div class="flex justify-center gap-3">
            <a href="<?= path('auth', 'register') ?>"
               class="px-4 py-2 bg-[#1A237E] text-white text-sm font-medium rounded-lg hover:bg-[#141A5F] transition">
                S'inscrire
            </a>
            <a href="<?= path('auth', 'login') ?>"
               class="px-4 py-2 border border-gray-300 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-100 transition">
                Se connecter
            </a>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>

    <div class="mt-4">
        <a href="<?= path('article', 'home') ?>" class="text-sm text-gray-500 hover:text-gray-700 transition">
            <i class="fa-solid fa-arrow-left mr-1"></i> Retour aux articles
        </a>
    </div>
</div>

<script>
function toggleEditComment(id) {
    var texte  = document.getElementById('texte-com-'  + id);
    var form   = document.getElementById('edit-form-'  + id);
    texte.classList.toggle('hidden');
    form.classList.toggle('hidden');
}

function basculerJaime(btn) {
    if (btn.dataset.login === '1') {
        window.location.href = '<?= path('auth', 'login') ?>';
        return;
    }
    if (btn.dataset.enCours === '1') return;
    btn.dataset.enCours = '1';

    fetch('<?= WEBROOT ?>likejs/basculer', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: btn.dataset.type, id: btn.dataset.id })
    })
    .then(function (r) {
        if (r.status === 401) {
            window.location.href = '<?= path('auth', 'login') ?>';
            return null;
        }
        return r.json();
    })
    .then(function (data) {
        if (!data || !data.success) return;
        var icone = btn.querySelector('i');
        var count = btn.querySelector('.jaime-count');
        count.textContent = data.total;
        if (data.aime) {
            icone.classList.remove('fa-regular');
            icone.classList.add('fa-solid');
            btn.classList.add('text-red-500');
            btn.classList.remove('text-gray-400', 'text-gray-300');
            if (window.battreCoeur) window.battreCoeur(btn);
        } else {
            icone.classList.remove('fa-solid');
            icone.classList.add('fa-regular');
            btn.classList.remove('text-red-500');
            btn.classList.add(btn.dataset.type === 'article' ? 'text-gray-400' : 'text-gray-300');
        }
    })
    .catch(function () {})
    .then(function () { btn.dataset.enCours = '0'; });
}
</script>
