<?php
/** Fichiers lus par les moteurs de recherche. @var string $fichierSeo */
require_once ROOT . "config/seo.php";
require_once ROOT . "models/articleModel.php";

if ($fichierSeo === "sitemap.xml") {
    $articles = findArticlesPourMoteurs();
    $adresses = [
        ["", $articles ? $articles[0]["date_publication"] : null],
        ["page/apropos", null],
        ["page/contact", null],
    ];
    foreach ($articles as $article) {
        $adresses[] = [cheminArticle($article), $article["date_publication"]];
    }

    header("Content-Type: application/xml; charset=utf-8");
    echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
    foreach ($adresses as [$chemin, $date]) {
        echo "  <url><loc>", htmlspecialchars(adresseOfficielle($chemin), ENT_XML1), "</loc>",
             $date ? "<lastmod>" . date("Y-m-d", strtotime($date)) . "</lastmod>" : "", "</url>\n";
    }
    echo "</urlset>\n";
    return;
}

header("Content-Type: text/plain; charset=utf-8");

if ($fichierSeo === "robots.txt") {
    echo "User-agent: *\n";
    foreach (["articlejs", "authjs", "categoriejs", "commentairejs", "likejs", "newsletterjs", "notificationjs", "pagejs", "utilisateurjs"] as $api) {
        echo "Disallow: /$api/\n";
    }
    echo "\nSitemap: ", adresseOfficielle("sitemap.xml"), "\n";
} elseif ($fichierSeo === "llms.txt") {
    echo "# ", NOM_SITE, "\n\n";
    echo "> Blog participatif sénégalais, en français. Les auteurs publient, l'équipe relit chaque article avant sa mise en ligne, les lecteurs commentent.\n\n";
    echo "## Pages\n\n";
    echo "- [Accueil](", adresseOfficielle(), "): les derniers articles\n";
    echo "- [À propos](", adresseOfficielle("page/apropos"), "): le projet et son fonctionnement\n";
    echo "- [Contact](", adresseOfficielle("page/contact"), "): écrire à l'équipe\n\n## Articles\n\n";
    foreach (findArticlesPourMoteurs() as $article) {
        echo "- [", str_replace(["[", "]", "\n"], ["(", ")", " "], $article["titre"]), "](",
             adresseOfficielle(cheminArticle($article)), "): ", extrait($article["contenu"], 140), "\n";
    }
} else {
    echo INDEXNOW_CLE;
}
