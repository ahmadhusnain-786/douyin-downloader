

<?php $__env->startSection('title', 'Douyin Video Downloader – Download Douyin Videos'); ?>
<?php $__env->startSection('description', 'Download publicly available Douyin videos in the best available quality with a fast and simple online downloader.'); ?>

<?php $__env->startSection('content'); ?>

    <section class="hero">
        <div class="container-narrow">

            <span class="hero-badge">
                <span class="dot"></span>
                No registration. No watermarks added.
            </span>

            <h1>Download Douyin Videos</h1>

            <p class="lead">
                Save publicly available Douyin videos in the best available quality —
                fast, simple, and mobile-friendly.
            </p>

            <form id="downloader-form" class="downloader" autocomplete="off" novalidate>
                <?php echo csrf_field(); ?>

                <div class="downloader-input-wrap">
                    <i class="bi bi-link-45deg icon" aria-hidden="true"></i>
                    <label for="url-input" class="visually-hidden">Douyin video link</label>
                    <input
                        type="text"
                        id="url-input"
                        name="url"
                        inputmode="url"
                        placeholder="Paste Douyin video link here…"
                        aria-label="Douyin video link"
                        required>
                </div>

                <div class="downloader-actions">
                    <button type="button" id="btn-paste" class="btn btn-ghost btn-icon"
                            title="Paste from clipboard" aria-label="Paste from clipboard">
                        <i class="bi bi-clipboard"></i>
                    </button>

                    <button type="button" id="btn-clear" class="btn btn-ghost btn-icon"
                            title="Clear input" aria-label="Clear input">
                        <i class="bi bi-x-lg"></i>
                    </button>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-download" aria-hidden="true"></i>
                        Download
                    </button>
                </div>
            </form>

            <p class="hint">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                Supports public Douyin video links and share links.
            </p>

            <div id="result-area" class="result-area" aria-live="polite">
                <div class="result-card">
                    <div class="result-body"></div>
                </div>
            </div>

        </div>
    </section>

    <section class="section-sm">
        <div class="container-wide">
            <div class="grid grid-3">
                <div class="card">
                    <div class="card-icon"><i class="bi bi-lightning-charge"></i></div>
                    <h3>Fast</h3>
                    <p>Optimized resolver and streaming download engine — no waiting for server-side transcoding.</p>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="bi bi-person-x"></i></div>
                    <h3>No Registration</h3>
                    <p>Paste a link, get your video. No accounts, no sign-ups, no email required.</p>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="bi bi-phone"></i></div>
                    <h3>Mobile Friendly</h3>
                    <p>Designed for phones first. Works beautifully on desktop, tablet, and mobile.</p>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="bi bi-badge-hd"></i></div>
                    <h3>Best Available Quality</h3>
                    <p>We always pick the original or highest-quality legitimate source Douyin provides.</p>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="bi bi-shield-lock"></i></div>
                    <h3>Privacy-Conscious</h3>
                    <p>No cookies, no tracking, no raw IP storage. Short-lived download tokens only.</p>
                </div>
                <div class="card">
                    <div class="card-icon"><i class="bi bi-hand-thumbs-up"></i></div>
                    <h3>Respectful</h3>
                    <p>We do not bypass logins, remove watermarks from pixels, or access private content.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="how-it-works" class="section">
        <div class="container-wide">
            <h2 class="section-title">How It Works</h2>
            <p class="section-sub">Four steps. That's it.</p>
            <div class="grid grid-4 steps">
                <div class="step">
                    <h3>Copy the Link</h3>
                    <p>Tap Share on the Douyin app and copy the video link.</p>
                </div>
                <div class="step">
                    <h3>Paste It Here</h3>
                    <p>Paste into the input above. The paste button handles the clipboard for you.</p>
                </div>
                <div class="step">
                    <h3>Process</h3>
                    <p>We resolve the video and find the best available legitimate source.</p>
                </div>
                <div class="step">
                    <h3>Download</h3>
                    <p>Choose a quality and download directly to your device.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="faq" class="section">
        <div class="container-narrow">
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-sub">Short, honest answers.</p>

            <details class="faq-item">
                <summary>Is this service affiliated with Douyin or ByteDance?</summary>
                <div class="faq-body">No. This is an independent tool. We are not affiliated with, endorsed by, or sponsored by Douyin, ByteDance, or TikTok.</div>
            </details>
            <details class="faq-item">
                <summary>Do I need an account?</summary>
                <div class="faq-body">No. There is no sign-up, no login, and no account required.</div>
            </details>
            <details class="faq-item">
                <summary>Does this downloader remove watermarks?</summary>
                <div class="faq-body">We never remove watermarks from a video's pixels. If Douyin itself provides a watermark-free source for a given post, we prefer it.</div>
            </details>
            <details class="faq-item">
                <summary>Are downloads stored on your server?</summary>
                <div class="faq-body">No. We stream media directly from Douyin's servers to your browser. Only anonymous metadata is cached briefly.</div>
            </details>
            <details class="faq-item">
                <summary>Can I download private or protected videos?</summary>
                <div class="faq-body">No. We only process publicly accessible content. We do not bypass logins, CAPTCHAs, or private-account restrictions.</div>
            </details>
        </div>
    </section>

    <section id="about" class="section-sm">
        <div class="container-narrow">
            <div class="privacy-banner">
                <i class="bi bi-shield-check" aria-hidden="true"></i>
                <div>
                    <strong style="color:var(--text);">Privacy &amp; Legal Notice.</strong>
                    We do not store raw IP addresses, cookies, or personal data. We do not access private content. Downloading copyrighted material without permission may be illegal in your country — please use responsibly.
                </div>
            </div>
        </div>
    </section>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\AHMAD\Desktop\douyin-downloader\resources\views/home/index.blade.php ENDPATH**/ ?>