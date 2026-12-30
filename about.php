<?php
$metaOptions = [
    'title' => 'About Us',
    'description' => 'Learn about Zetu Build Solutions, a Gatundu-based construction company guided by integrity, quality workmanship and professional service.',
];
require __DIR__ . '/includes/header.php';
?>

<section class="home-hero about-hero" aria-labelledby="about-hero-title">
    <div class="home-hero__image" aria-hidden="true">
        <img src="<?= h(asset_url('images/hero/construction-site.jpg')) ?>" alt="" fetchpriority="high">
    </div>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content about-hero__content">
        <nav class="about-breadcrumbs" aria-label="Breadcrumb">
            <ol>
                <li><a href="<?= h(url('index.php')) ?>">Home</a></li>
                <li aria-current="page">About Us</li>
            </ol>
        </nav>
        <p class="home-hero__eyebrow">
            <span>Company profile</span>
            <span class="home-hero__separator" aria-hidden="true">·</span>
            <span>Gatundu, Kenya</span>
        </p>
        <h1 class="home-hero__title about-hero__title" id="about-hero-title">
            About <span>Zetu Build Solutions.</span>
        </h1>
        <p class="home-hero__intro about-hero__intro">
            Construction services guided by integrity, thoughtful workmanship and a professional
            commitment to the people and projects we serve.
        </p>
    </div>
</section>

<section class="section about-introduction" aria-labelledby="about-introduction-title">
    <div class="container about-introduction__layout">
        <div>
            <p class="eyebrow">Who we are</p>
            <h2 class="section-heading__title" id="about-introduction-title">
                Practical construction, grounded in trust.
            </h2>
        </div>
        <div class="about-introduction__copy">
            <p>
                Zetu Build Solutions (ZBS) is a construction company based in Gatundu,
                Kiambu County, Kenya. We provide building construction, foundations and
                structural works, masonry and blockwork, renovations and extensions,
                terrazzo works, painting, slab construction, and construction labour supply.
            </p>
            <p>
                Our guiding principle, <strong>Building With Integrity</strong>, shapes how
                we approach our work: with care for quality, honest communication and
                professionalism at every stage.
            </p>
            <a class="text-link" href="<?= h(url('services.php')) ?>">
                Explore our services <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</section>

<section class="section section-soft about-story" aria-labelledby="about-story-title">
    <div class="container about-story__layout">
        <div class="about-story__statement">
            <p class="eyebrow">Our story</p>
            <h2 class="section-heading__title" id="about-story-title">
                Built on the way we do the work.
            </h2>
            <span class="about-story__accent" aria-hidden="true"></span>
        </div>
        <div class="about-story__copy">
            <p>
                At ZBS, our story is expressed in the care we bring to each conversation and
                construction brief. We believe good building is about more than the finished
                structure: it also depends on understanding what matters to the client,
                communicating clearly and treating the agreed work with respect.
            </p>
            <p>
                Based in Gatundu, we focus on providing practical construction services
                shaped around each project's needs. We approach every brief with an aim to
                work carefully, act transparently and remain accountable for our part in the
                process.
            </p>
            <p class="about-story__signature"><?= h(site_setting('company_name', APP_NAME)) ?> <span>·</span> <?= h(site_setting('company_tagline', APP_TAGLINE)) ?></p>
        </div>
    </div>
</section>

<section class="section about-purpose" aria-labelledby="about-purpose-title">
    <div class="container">
        <div class="section-heading section-heading--center about-purpose__heading">
            <p class="eyebrow">Our purpose and direction</p>
            <h2 class="section-heading__title" id="about-purpose-title">What guides us forward.</h2>
        </div>
        <div class="about-purpose__grid">
            <article class="purpose-card">
                <span class="purpose-card__label">Our mission</span>
                <h3>Deliver considered construction solutions.</h3>
                <p>
                    To provide construction services with quality workmanship, honest
                    communication and responsible attention to each client's needs.
                </p>
            </article>
            <article class="purpose-card purpose-card--dark">
                <span class="purpose-card__label">Our vision</span>
                <h3>Be a trusted partner in building.</h3>
                <p>
                    To be known by the people we work with for integrity, reliable service
                    and construction work shaped around lasting value.
                </p>
            </article>
        </div>
    </div>
</section>

<section class="section section-soft about-values" aria-labelledby="about-values-title">
    <div class="container">
        <div class="section-heading about-values__heading">
            <div>
                <p class="eyebrow">What we stand for</p>
                <h2 class="section-heading__title" id="about-values-title">Our core values.</h2>
            </div>
            <p class="section-heading__text">
                These principles shape our decisions, our communication and the care we bring to each project.
            </p>
        </div>
        <ul class="about-values__grid">
            <li class="about-value">
                <span class="about-value__number">01</span>
                <h3>Integrity</h3>
                <p>We value honest communication and straightforward dealings.</p>
            </li>
            <li class="about-value">
                <span class="about-value__number">02</span>
                <h3>Quality</h3>
                <p>We give attention to workmanship, materials and the details of the agreed work.</p>
            </li>
            <li class="about-value">
                <span class="about-value__number">03</span>
                <h3>Professionalism</h3>
                <p>We approach our responsibilities with care, respect and clear communication.</p>
            </li>
            <li class="about-value">
                <span class="about-value__number">04</span>
                <h3>Reliability</h3>
                <p>We aim to follow through on commitments and keep clients informed.</p>
            </li>
            <li class="about-value">
                <span class="about-value__number">05</span>
                <h3>Accountability</h3>
                <p>We take responsibility for our work and address matters openly.</p>
            </li>
            <li class="about-value">
                <span class="about-value__number">06</span>
                <h3>Customer satisfaction</h3>
                <p>We listen to client priorities and keep their needs central to the work.</p>
            </li>
        </ul>
    </div>
</section>

<section class="section about-approach" aria-labelledby="about-approach-title">
    <div class="container">
        <div class="section-heading section-heading--center about-approach__heading">
            <p class="eyebrow">How we work</p>
            <h2 class="section-heading__title" id="about-approach-title">A thoughtful approach to construction.</h2>
            <p class="section-heading__text">
                Each project is different. We use these principles to keep the work clear, considered and focused.
            </p>
        </div>
        <ol class="about-approach__steps">
            <li class="approach-step">
                <span class="approach-step__number">01</span>
                <h3>Understand the brief</h3>
                <p>Listen to the client's priorities, intended use and construction needs.</p>
            </li>
            <li class="approach-step">
                <span class="approach-step__number">02</span>
                <h3>Clarify the scope</h3>
                <p>Discuss the work openly so expectations and responsibilities are understood.</p>
            </li>
            <li class="approach-step">
                <span class="approach-step__number">03</span>
                <h3>Work with care</h3>
                <p>Give attention to workmanship and the details involved in the agreed work.</p>
            </li>
            <li class="approach-step">
                <span class="approach-step__number">04</span>
                <h3>Communicate and follow through</h3>
                <p>Keep communication practical and take accountability throughout our involvement.</p>
            </li>
        </ol>
    </div>
</section>

<section class="section about-quality" aria-labelledby="about-quality-title">
    <div class="container about-quality__layout">
        <div class="about-quality__content">
            <p class="eyebrow">Quality and workmanship</p>
            <h2 class="section-heading__title" id="about-quality-title">
                Care in the details. Respect for the work.
            </h2>
            <p>
                We are committed to approaching each construction task with attention,
                communicating clearly about the agreed scope and treating the client's
                property and priorities with respect.
            </p>
            <p>
                Quality is part of the everyday decisions in a build—from preparation and
                coordination to the finish. We aim to do the work carefully and address
                questions openly as they arise.
            </p>
        </div>
        <div class="about-quality__panel">
            <p class="about-quality__panel-title">Our commitment</p>
            <ul>
                <li><span aria-hidden="true">✓</span> Work carried out with care and attention</li>
                <li><span aria-hidden="true">✓</span> Clear conversations about project needs</li>
                <li><span aria-hidden="true">✓</span> Respect for the agreed scope and priorities</li>
                <li><span aria-hidden="true">✓</span> Accountability in how we work</li>
            </ul>
        </div>
    </div>
</section>

<section class="about-cta" aria-labelledby="about-cta-title">
    <div class="container about-cta__inner">
        <div>
            <p class="eyebrow">Building With Integrity</p>
            <h2 id="about-cta-title">Let’s discuss what you’re planning.</h2>
            <p>Tell us about your construction needs and we’ll be glad to start a conversation.</p>
        </div>
        <div class="about-cta__actions">
            <a class="button button--primary button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
            <a class="button button--outline-light button--large" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>