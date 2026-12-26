<div class="max-w-4xl mx-auto my-8 px-4">
    <div class="mb-6 pb-4 border-b border-gray-200">
        <h1 class="text-2xl font-bold text-gray-800">Messages reçus</h1>
        <p class="text-sm text-gray-500 mt-1">
            <?= $total ?> message<?= $total > 1 ? 's' : '' ?> envoyé<?= $total > 1 ? 's' : '' ?> depuis la page Contact.
        </p>
    </div>

    <?php if (empty($messages)): ?>
        <p class="bg-white rounded-xl border border-gray-100 shadow-sm p-12 text-center text-sm text-gray-500">Aucun message pour l'instant.</p>
    <?php else: ?>
        <div class="space-y-4">
        <?php foreach ($messages as $m): ?>
            <article class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-semibold text-gray-900 break-words"><?= htmlspecialchars($m['sujet']) ?></h2>
                        <p class="text-xs text-gray-500 mt-0.5 break-words">
                            <?= htmlspecialchars($m['nom']) ?> · <?= htmlspecialchars($m['email']) ?>
                            · <?= date('d/m/Y à H:i', strtotime($m['date_envoi'])) ?>
                        </p>
                    </div>
                    <a href="mailto:<?= rawurlencode($m['email']) ?>?subject=<?= rawurlencode('Re : ' . $m['sujet']) ?>"
                       class="self-start flex-shrink-0 px-3 py-1.5 bg-[#1A237E] text-white text-xs font-medium rounded-lg hover:bg-[#141A5F] transition">
                        <i class="fa-solid fa-reply mr-1"></i> Répondre
                    </a>
                </div>
                <p class="text-sm text-gray-700 mt-3 whitespace-pre-line break-words"><?= htmlspecialchars($m['message']) ?></p>
            </article>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php require_once ROOT . "/views/partials/pagination.php"; ?>
</div>
