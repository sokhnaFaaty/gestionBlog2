<?php
$filtres        = $filtres ?? ["id_auteur" => null, "id_categorie" => null, "q" => ""];
$auteurFiltre   = $filtres["id_auteur"] ?? null;
$categorieFiltre = $filtres["id_categorie"] ?? null;
$recherche      = $filtres["q"] ?? "";
$aDesFiltres    = $auteurFiltre || $categorieFiltre || $recherche !== "";
?>
<?php if (!isConnected()): ?>
<div class="hero-encre bg-[#1A237E] text-white py-12 sm:py-16 px-4 rounded-2xl mb-10 text-center shadow-lg">
    <h1 class="text-2xl sm:text-4xl font-bold mb-6 leading-snug">Plume &amp; Clic, le blog où
        <span class="souligne">chacun peut écrire<svg class="souligne-trait" viewBox="0 0 300 20" preserveAspectRatio="none" aria-hidden="true"><path d="M3 12C40 5 78 4 118 7S198 14 238 9 284 5 297 7"/></svg><?php $classeLogo = 'souligne-plume'; require ROOT . "/views/partials/logo.php"; ?></span></h1>
    <p class="hero-suite text-indigo-100 mb-6 text-sm">Technologie, culture, idées : lisez les articles de nos auteurs et rejoignez la communauté pour commenter.</p>
    <div class="hero-suite flex justify-center gap-4" style="--rang:1">
        <a href="<?= path('auth', 'register') ?>"
           class="px-6 py-2.5 bg-white text-[#1A237E]  font-semibold rounded-lg hover:bg-indigo-50 transition text-sm">
            S'inscrire
        </a>
        <a href="<?= path('auth', 'login') ?>"
           class="px-6 py-2.5 border border-white text-white font-semibold rounded-lg hover:bg-[#141A5F] transition text-sm">
            Se connecter
        </a>
    </div>
</div>
<?php endif; ?>

<div class="max-w-4xl mx-auto">
    <h2 data-mv class="titre-encre text-xl font-bold text-gray-800 mb-6">Articles publiés</h2>

    <!-- Filtres & recherche -->
    <form method="GET" action="<?= path('article', 'home') ?>"
          class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div class="relative sm:col-span-2 lg:col-span-1">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" name="q" value="<?= htmlspecialchars($recherche) ?>"
                       placeholder="Rechercher un article..." aria-label="Rechercher un article" maxlength="100"
                       class="w-full pl-9 pr-3 py-2.5 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-[#1A237E] focus:border-[#1A237E] outline-none transition">
            </div>

            <select name="auteur" aria-label="Filtrer par auteur"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 focus:ring-2 focus:ring-[#1A237E] focus:border-[#1A237E] outline-none transition">
                <option value="">Tous les auteurs</option>
                <?php foreach (($auteurs ?? []) as $a): ?>
                    <option value="<?= $a['id_utilisateur'] ?>"
                        <?= (string)$auteurFiltre === (string)$a['id_utilisateur'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars(trim(($a['prenom'] ?? '') . ' ' . $a['nom'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="categorie" aria-label="Filtrer par catégorie"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg text-sm text-gray-700 focus:ring-2 focus:ring-[#1A237E] focus:border-[#1A237E] outline-none transition">
                <option value="">Toutes les catégories</option>
                <?php foreach (($categories ?? []) as $c): ?>
                    <option value="<?= $c['id_categorie'] ?>"
                        <?= (string)$categorieFiltre === (string)$c['id_categorie'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['libelle']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="flex gap-2">
                <button type="submit"
                        class="flex-1 px-4 py-2.5 bg-[#1A237E] text-white text-sm font-medium rounded-lg hover:bg-[#141A5F] transition shadow-sm">
                    <i class="fa-solid fa-filter mr-1"></i> Filtrer
                </button>
                <?php if ($aDesFiltres): ?>
                <a href="<?= path('article', 'home') ?>"
                   title="Réinitialiser les filtres"
                   class="px-3 py-2.5 border border-gray-300 text-gray-600 text-sm font-medium rounded-lg hover:bg-gray-50 transition">
                    <i class="fa-solid fa-xmark"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if (empty($articles)): ?>
        <p class="text-center text-gray-400 py-16">
            <?= $aDesFiltres ? 'Aucun article ne correspond à votre recherche.' : 'Aucun article publié pour le moment.' ?>
        </p>
    <?php else: ?>
        <div class="space-y-4">
        <?php foreach ($articles as $article): ?>
            <div data-mv class="carte-article bg-white rounded-xl border border-gray-100 shadow-sm p-6 hover:shadow-md transition-shadow duration-300">
                <div class="flex flex-col sm:flex-row items-start gap-6">

                    <?php if (!empty($article['image'])): ?>
                        <div class="pinceau w-full sm:w-48 h-44 sm:h-32 flex-shrink-0 rounded-lg overflow-hidden bg-gray-100 border border-gray-200">
                            <img src="<?= WEBROOT ?>uploads/<?= htmlspecialchars($article['image']) ?>"
                                 alt="<?= htmlspecialchars($article['titre']) ?>"
                                 onerror="this.onerror=null;this.src='<?= WEBROOT ?>uploads/image-indisponible.svg'"
                                 loading="lazy"
                                 class="w-full h-full object-cover">
                        </div>
                    <?php else: ?>
                        <div class="w-full sm:w-48 h-32 flex-shrink-0 rounded-lg overflow-hidden bg-gray-100 flex items-center justify-center border border-gray-200">
                            <span class="text-gray-400 text-xs">Pas d'image</span>
                        </div>
                    <?php endif; ?>

                    <div class="flex-1">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs bg-blue-50 text-[#1A237E] border border-blue-100 mb-2">
                            <?= htmlspecialchars($article['categorie_nom']) ?>
                        </span>
                        <h3 class="text-lg font-semibold text-gray-900">
                            <a href="<?= WEBROOT . cheminArticle($article) ?>"
                               class="lien-encre hover:text-[#1A237E]"><?= htmlspecialchars($article['titre']) ?></a>
                        </h3>
                        <p class="text-sm text-gray-500 mt-1">
                            Par <strong><?= htmlspecialchars($article['utilisateur_nom']) ?></strong>
                            · <?= date('d/m/Y', strtotime($article['date_publication'])) ?>
                            · <?= $article['nb_commentaires'] ?> commentaire(s)
                            · <i class="fa-solid fa-heart text-red-400"></i> <?= (int)$article['nb_jaimes'] ?>
                        </p>
                        <p class="text-sm text-gray-600 mt-3 line-clamp-2">
                            <?= htmlspecialchars(extrait($article['contenu'], 200)) ?>
                        </p>
                    </div>
                </div>
                <div class="mt-4">
                    <a aria-label="Lire la suite : <?= htmlspecialchars($article['titre']) ?>" href="<?= WEBROOT . cheminArticle($article) ?>"
                       class="text-sm font-medium text-[#1A237E]  hover:text-[#141A5F] transition">
                        Lire la suite <i class="fleche fa-solid fa-arrow-right ml-1"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once ROOT . "/views/partials/pagination.php"; ?>
