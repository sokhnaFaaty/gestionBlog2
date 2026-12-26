<?php
// Adresse d'une page de la liste, en gardant les filtres. La page 1 n'a pas de "?page=1".
$lienPage = function (int $numero): string {
    $parametres = array_diff_key($_GET, ["controller" => 1, "action" => 1, "page" => 1]);
    if ($numero > 1) $parametres["page"] = $numero;
    $chemin = (string)parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
    return htmlspecialchars($chemin . ($parametres ? "?" . http_build_query($parametres) : ""));
};
?>
<?php if ($totalPages > 1): ?>
<div class="flex items-center justify-center gap-2 mt-8">

    <!-- Bouton précédent -->
    <?php if ($page > 1): ?>
        <a href="<?= $lienPage($page - 1) ?>"
           class="px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 transition">
            <i class="fa-solid fa-chevron-left"></i><span class="sr-only">Page précédente</span>
        </a>
    <?php endif; ?>

    <!-- Numéros de pages -->
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="<?= $lienPage($i) ?>"
           class="px-3 py-2 rounded-lg border text-sm font-medium transition
           <?= $i === (int)$page
               ? 'bg-[#1A237E] text-white border-[#1A237E]'
               : 'border-gray-300 text-gray-600 hover:bg-gray-50' ?>">
            <?= $i ?>
        </a>
    <?php endfor; ?>

    <!-- Bouton suivant -->
    <?php if ($page < $totalPages): ?>
        <a href="<?= $lienPage($page + 1) ?>"
           class="px-3 py-2 rounded-lg border border-gray-300 text-sm text-gray-600 hover:bg-gray-50 transition">
            <i class="fa-solid fa-chevron-right"></i><span class="sr-only">Page suivante</span>
        </a>
    <?php endif; ?>

</div>
<?php endif; ?>