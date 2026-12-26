<?php
// Ce que Google, Bing et les réseaux sociaux lisent dans chaque page.
// Une page sans $seo["chemin"] n'est pas proposée aux moteurs (espaces privés, formulaires de compte...).

function adresseOfficielle(string $chemin = ""): string {
    return URL_SITE . "/" . $chemin;
}

function seoPage(string $chemin, string $titre, string $description, string $type = "WebPage"): array {
    return [
        "chemin"      => $chemin,
        "titre"       => $titre,
        "description" => $description,
        "donnees"     => [[
            "@type"       => $type,
            "name"        => $titre,
            "description" => $description,
            "url"         => adresseOfficielle($chemin),
            "inLanguage"  => "fr",
            "isPartOf"    => ["@id" => adresseOfficielle("#site")],
        ]],
    ];
}

function seoAccueil(int $page, bool $filtree): array {
    // Les résultats de recherche et de filtre n'ont pas à être dans Google.
    if ($filtree) {
        return ["titre" => "Recherche d'articles"];
    }
    $editeur = [
        "@type" => "Organization",
        "@id"   => adresseOfficielle("#editeur"),
        "name"  => NOM_SITE,
        "url"   => adresseOfficielle(),
        "logo"  => adresseOfficielle("assets/images/icone-512.png"),
    ];
    return [
        "chemin"      => $page > 1 ? "?page=$page" : "",
        "titre"       => "Blog participatif sénégalais" . ($page > 1 ? " (page $page)" : ""),
        "description" => "Plume & Clic, le blog participatif né au Sénégal : technologie, culture, idées et développement personnel. Lisez, commentez et publiez vos articles."
                       . ($page > 1 ? " Page $page." : ""),
        "donnees"     => [
            $editeur,
            [
                "@type"           => "WebSite",
                "@id"             => adresseOfficielle("#site"),
                "name"            => NOM_SITE,
                "url"             => adresseOfficielle(),
                "inLanguage"      => "fr",
                "publisher"       => ["@id" => adresseOfficielle("#editeur")],
                "potentialAction" => [
                    "@type"       => "SearchAction",
                    "target"      => ["@type" => "EntryPoint", "urlTemplate" => adresseOfficielle("?q={search_term_string}")],
                    "query-input" => "required name=search_term_string",
                ],
            ],
        ],
    ];
}

function seoArticle(array $article): array {
    $chemin = cheminArticle($article);
    $resume = extrait($article["contenu"], 155);
    $image  = !empty($article["image"]) ? "uploads/" . rawurlencode($article["image"]) : null;

    $donnees = [
        "@type"            => "BlogPosting",
        "headline"         => mb_substr($article["titre"], 0, 110),
        "description"      => $resume,
        "url"              => adresseOfficielle($chemin),
        "mainEntityOfPage" => adresseOfficielle($chemin),
        "datePublished"    => date("c", strtotime($article["date_publication"])),
        "articleSection"   => $article["categorie_nom"],
        "wordCount"        => count(preg_split('/\s+/u', trim($article["contenu"]))),
        "inLanguage"       => "fr",
        "author"           => ["@type" => "Person", "name" => $article["utilisateur_nom"]],
        "publisher"        => [
            "@type" => "Organization",
            "name"  => NOM_SITE,
            "logo"  => ["@type" => "ImageObject", "url" => adresseOfficielle("assets/images/icone-512.png")],
        ],
    ];
    if ($image) {
        $donnees["image"] = adresseOfficielle($image);
    }

    return [
        "chemin"      => $chemin,
        "titre"       => $article["titre"],
        "description" => $resume,
        "image"       => $image,
        "article"     => $donnees["datePublished"],
        "donnees"     => [$donnees, [
            "@type"           => "BreadcrumbList",
            "itemListElement" => [
                ["@type" => "ListItem", "position" => 1, "name" => "Accueil", "item" => adresseOfficielle()],
                ["@type" => "ListItem", "position" => 2, "name" => $article["titre"]],
            ],
        ]],
    ];
}
