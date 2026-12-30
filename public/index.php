<?php require dirname(__DIR__).'/app.php'; ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>By Eye · Image comparisons</title><link rel="stylesheet" href="style.css"><script defer src="app.js"></script></head><body>
<header><a class="brand" href="./" aria-label="By Eye home"><i></i>by <span>eye</span></a><span class="mark">IMAGE REVIEW ROOM</span></header>
<main>
<?php if ($error): ?><p role="alert"><?=e($error)?></p><?php endif ?>
<?php if (!$cut): ?>
<div class="kicker">COMPARISON SETUP</div><h1>Choose <em>by eye.</em></h1><p class="intro">Two images. One question. Let fresh eyes decide.</p>
<form method="post" enctype="multipart/form-data"><?php hidden('create'); ?>
<label class="field">Voting question<input name="question" maxlength="160" required value="<?=e((string)($_POST['question'] ?? 'Which version would make you press play?'))?>"></label>
<div class="pair uploads"><?php foreach (['a','b'] as $i=>$key): ?>
<section><div class="framehead"><b>FRAME <?=strtoupper($key)?></b><span>STILL IMAGE</span></div>
<label class="drop"><span class="plus">+</span><strong>Choose image <?=strtoupper($key)?></strong><small>JPEG / PNG / WEBP · 6 MB max</small><input type="file" name="<?=$key?>" accept="image/jpeg,image/png,image/webp" required><img alt="" hidden></label>
<label class="field minor">Private label <input name="label_<?=$key?>" maxlength="60" placeholder="<?=$i===0?'e.g. Warm grade':'e.g. Cool grade'?>" value="<?=e((string)($_POST['label_'.$key] ?? ''))?>"></label></section><?php endforeach ?></div>
<div class="bar"><span>Labels stay hidden until the reveal.</span><button class="accent">Create comparison ↗</button></div></form>
<?php elseif ($cut['closed']): ?>
<div class="kicker">FINAL REVEAL</div><h1><?=e($cut['question'])?></h1>
<p class="intro"><?=run('SELECT COUNT(*) FROM votes WHERE cut=?',[$id])->fetchColumn()?> total votes · Voting closed</p><div class="pair">
<?php foreach ($frames as $f): $rows=run('SELECT note FROM votes WHERE cut=? AND frame=? ORDER BY rowid',[$id,$f['id']])->fetchAll(); ?>
<section><img class="still" src="?image=<?=$f['id']?>" alt="<?=e($f['label'])?>"><h2><?=e($f['label'])?></h2><b class="count"><?=count($rows)?> <?=count($rows)===1?'vote':'votes'?></b>
<?php foreach ($rows as $row) if ($row['note']!==''): ?><blockquote><?=e($row['note'])?></blockquote><?php endif ?></section><?php endforeach ?></div>
<?php elseif ($admin): ?>
<div class="kicker">PRIVATE CONTROL ROOM</div><h1><?=e($cut['question'])?></h1>
<p class="intro"><strong><?=run('SELECT COUNT(*) FROM votes WHERE cut=?',[$id])->fetchColumn()?></strong> votes received · <a href="<?=e($here)?>">Refresh turnout</a></p>
<?php foreach (['Voting link'=>$url,'Private creator link'=>$here] as $name=>$link): ?>
<label class="field"><?=$name?><input readonly class="share" value="<?=e($link)?>"></label><button type="button" class="copy" hidden>Copy link</button>
<?php endforeach ?><p>Keep your creator link to check turnout and close the vote.</p><details><summary>Close voting</summary><form method="post"><?php hidden('close'); ?><p>This reveals the labels, votes and comments to everyone with the voting link.</p><button class="accent">Close and reveal results</button></form></details>
<?php elseif ($vote): ?>
<div class="kicker">BALLOT RECEIVED</div><h1>Your vote is <em>in.</em></h1>
<?php if (isset($_GET['done']) || $vote['note']!==''): ?><p class="intro">Come back to this link after voting closes for the reveal.</p>
<?php else: ?><form method="post"><?php hidden('note'); ?><label class="field">What tipped it for you? <small>Optional</small><textarea name="note" maxlength="240" placeholder="One detail that made the difference"></textarea></label><button class="accent">Save comment</button> <a href="<?=e($url)?>&amp;done=1">Finish without a comment</a></form><?php endif ?>
<?php else: ?>
<div class="kicker">BLIND REVIEW</div><h1><?=e($cut['question'])?></h1><p class="intro">Compare both images, then cast your vote.</p>
<div class="switch" hidden><button type="button" aria-pressed="true">View A</button><button type="button" aria-pressed="false">View B</button></div>
<div class="pair viewer"><?php foreach ($frames as $i=>$f): $letter=$i===0?'A':'B'; ?>
<section><div class="framehead"><b>FRAME <?=$letter?></b><span>CLICK TO ENLARGE</span></div><a class="zoom" href="?image=<?=$f['id']?>"><img class="still" src="?image=<?=$f['id']?>" alt="Frame <?=$letter?>"></a></section><?php endforeach ?></div>
<form class="choices" method="post"><?php hidden('vote'); ?><button name="slot" value="0">Vote for A</button><button name="slot" value="1">Vote for B</button></form>
<dialog><button type="button">Close ×</button><img alt="Enlarged frame"></dialog>
<?php endif ?></main></body></html>
