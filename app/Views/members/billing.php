<?php
/** @var array<string,mixed> $account @var array<string,mixed> $user @var bool $stripeLive @var bool $testMode @var bool $subscribed @var int $navMonth */
use App\Support\Csrf;
use App\Support\Plans;
use App\Support\View;
$current = (string) $account['plan'];
$requested = (string) ($account['requested_plan'] ?? '');
?>
<?php
$order = array_values(Plans::ALL);
$currentIndex = (int) array_search($current, $order, true);
$first = trim((string) ($user['first_name'] ?? '')) ?: (explode(' ', trim((string) ($user['name'] ?? '')))[0] ?? '');
$month = (int) ($navMonth ?? 0);
$cap = Plans::FREE_MONTHLY_LEADS;
?>
<section class="plan-hero">
  <div class="plan-hero__top">
    <div>
      <p class="plan-hero__eyebrow">Welcome back</p>
      <h1><?= $first !== '' ? View::e($first) . ', here&rsquo;s' : 'Here&rsquo;s' ?> your LeadCrazy plan</h1>
      <p class="plan-hero__biz"><?= View::e((string) $account['business_name']) ?></p>
    </div>
    <div class="plan-hero__current">
      <p><span aria-hidden="true"></span>Current plan</p>
      <strong><?= View::e(Plans::name($current)) ?></strong>
      <em>$<?= (int) Plans::price($current) ?> <small>/month</small></em>
    </div>
  </div>

  <ol class="plan-steps" aria-label="LeadCrazy plans">
    <?php foreach ($order as $i => $plan): ?>
      <li class="plan-step<?= $i <= $currentIndex ? ' is-reached' : '' ?><?= $i === $currentIndex ? ' is-current' : '' ?>">
        <span class="plan-step__dot" aria-hidden="true"><?= $i <= $currentIndex ? '&#10003;' : '' ?></span>
        <strong><?= View::e(Plans::name($plan)) ?></strong>
        <span class="plan-step__price">$<?= (int) Plans::price($plan) ?>/month</span>
        <?php if ($i === $currentIndex): ?>
          <span class="plan-step__btn plan-step__btn--here">You&rsquo;re here</span>
        <?php elseif ($i > $currentIndex): ?>
          <a class="plan-step__btn" href="#plan-<?= $plan ?>"><?= $requested === $plan ? 'Requested' : 'Upgrade &rarr;' ?></a>
        <?php endif; ?>
      </li>
    <?php endforeach; ?>
  </ol>

  <div class="plan-hero__foot">
    <p><?php if (Plans::hasLeadCap($current)): ?><strong><?= $month ?> of <?= $cap ?></strong> leads used this month<?php else: ?><strong>Unlimited leads</strong> &middot; <?= $month ?> this month<?php endif; ?>
      <?php if ($subscribed && !empty($account['plan_renews_at'])): ?> &middot; renews <?= View::e(date('M j, Y', strtotime((string) $account['plan_renews_at']) ?: 0)) ?><?php endif; ?></p>
    <div class="plan-hero__actions">
      <?php if ($subscribed || !empty($account['stripe_customer_id'])): ?>
        <form method="post" action="/members/billing/manage"><?= Csrf::field() ?><button class="plan-hero__btn plan-hero__btn--ghost" type="submit">Billing &amp; invoices</button></form>
      <?php endif; ?>
      <a class="plan-hero__btn" href="#plans"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>Compare plans</a>
    </div>
  </div>
</section>

<?php if ($stripeLive && $testMode): ?><div class="alert alert--info" style="margin-bottom:18px">Stripe is in test mode &mdash; no real cards are charged.</div><?php endif; ?>
<?php if ($subscribed && !empty($account['plan_renews_at'])): ?>
  <p class="muted">Your <?= View::e(Plans::name($current)) ?> plan renews on <?= View::e(date('F j, Y', strtotime((string) $account['plan_renews_at']) ?: 0)) ?>.
  <?= ($account['stripe_status'] ?? '') === 'past_due' ? '<strong style="color:var(--red)">Your last payment failed &mdash; update your card under "Manage billing".</strong>' : '' ?></p>
<?php endif; ?>
<?php if ($requested !== '' && $requested !== $current && !$stripeLive): ?>
  <div class="alert alert--info" style="margin-bottom:18px">You asked for <?= View::e(Plans::name($requested)) ?>. We will be in touch to set it up.</div>
<?php endif; ?>

<div class="plans" id="plans" style="margin-top:18px">
  <?php foreach (Plans::ALL as $plan): $d = Plans::DETAILS[$plan]; $isCurrent = $plan === $current; ?>
    <div id="plan-<?= $plan ?>" class="plan<?= $isCurrent ? ' plan--current' : ($plan === Plans::PRO ? ' plan--featured' : '') ?>">
      <?php if ($isCurrent): ?><span class="plan__tag" style="background:var(--green)">Your plan</span><?php endif; ?>
      <p class="plan__name"><?= View::e($d['name']) ?></p>
      <p class="plan__price">$<?= (int) $d['price'] ?><small><?= $d['price'] > 0 ? '/month' : '' ?></small></p>
      <p class="plan__tagline"><?= View::e($d['tagline']) ?></p>
      <ul><?php foreach ($d['features'] as $f): ?><li><?= View::e($f) ?></li><?php endforeach; ?></ul>
      <?php if ($isCurrent): ?>
        <button class="btn btn--ghost btn--block" disabled>Current plan</button>
      <?php elseif ($plan === Plans::FREE): ?>
        <?php if ($subscribed): ?>
          <form method="post" action="/members/billing/manage"><?= Csrf::field() ?><button class="btn btn--ghost btn--block" type="submit">Cancel in billing portal</button></form>
        <?php else: ?>
          <form method="post" action="/members/plan" data-confirm="Move to the Free plan? Offers, gallery and reviews will be hidden."><?= Csrf::field() ?><input type="hidden" name="plan" value="free"><button class="btn btn--ghost btn--block" type="submit">Switch to Free</button></form>
        <?php endif; ?>
      <?php elseif ($subscribed): ?>
        <form method="post" action="/members/billing/manage"><?= Csrf::field() ?><button class="btn btn--primary btn--block" type="submit">Switch to <?= View::e($d['name']) ?></button></form>
      <?php elseif ($stripeLive): ?>
        <form method="post" action="/members/billing/start"><?= Csrf::field() ?><input type="hidden" name="plan" value="<?= $plan ?>"><button class="btn btn--primary btn--block" type="submit">Upgrade &mdash; <?= View::e(Plans::priceLabel($plan)) ?></button></form>
      <?php else: ?>
        <form method="post" action="/members/plan"><?= Csrf::field() ?><input type="hidden" name="plan" value="<?= $plan ?>"><button class="btn btn--primary btn--block" type="submit"<?= $requested === $plan ? ' disabled' : '' ?>><?= $requested === $plan ? 'Requested' : 'Request this plan' ?></button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<p class="hint" style="margin-top:16px">Payments are processed securely by Stripe. Cancel any time; your plan runs to the end of the period you paid for.</p>
