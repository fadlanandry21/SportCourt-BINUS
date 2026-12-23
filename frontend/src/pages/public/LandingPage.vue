<script setup>
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import {
  ArrowRight, CheckCircle2, Clock, Eye, LayoutDashboard, Layers, LogIn,
  Mail, MapPin, Menu, Moon, Phone, Sun, UserPlus, X, Zap,
} from 'lucide-vue-next'
import { landingConfig } from '@/config/landingConfig'
import { useThemeStore } from '@/stores/theme'
import { useAuthStore } from '@/stores/auth'

const theme = useThemeStore()
const auth = useAuthStore()
const cfg = landingConfig
const mobileMenuOpen = ref(false)

const dashboardPath = computed(() =>
  auth.isAuthenticated ? auth.homeRouteForRole(auth.role) : '/login'
)

const navLinks = [
  { label: 'Home', href: '#home' },
  { label: 'About', href: '#about' },
  { label: 'Facilities', href: '#facilities' },
  { label: 'How It Works', href: '#how-it-works' },
  { label: 'Contact', href: '#contact' },
]

const icons = { easy: Zap, realtime: Clock, centralized: Layers, transparent: Eye }
const featureIcon = (key) => icons[key] || Eye
const closeMenu = () => (mobileMenuOpen.value = false)
</script>

<template>
  <div class="landing">
    <header class="navbar">
      <div class="wrap nav-inner">
        <a href="#home" class="brand" @click="closeMenu">
          <img v-if="cfg.brand.logoUrl" :src="cfg.brand.logoUrl" :alt="cfg.brand.name" class="logo" />
        </a>

        <nav class="nav-links" aria-label="Landing navigation">
          <a v-for="l in navLinks" :key="l.href" :href="l.href">{{ l.label }}</a>
        </nav>

        <div class="nav-actions">
          <button type="button" class="icon-btn" :aria-label="theme.isDark ? 'Aktifkan Light Mode' : 'Aktifkan Dark Mode'" @click="theme.toggle()">
            <Sun v-if="theme.isDark" :size="17" /><Moon v-else :size="17" />
          </button>
          <div class="desktop-auth">
            <RouterLink v-if="auth.isAuthenticated" :to="dashboardPath" class="btn btn-accent btn-sm">
              <LayoutDashboard :size="15" /> Dashboard
            </RouterLink>
            <template v-else>
              <RouterLink to="/login" class="btn btn-outline btn-sm"><LogIn :size="15" /> Login</RouterLink>
              <RouterLink to="/register" class="btn btn-primary btn-sm"><UserPlus :size="15" /> Register</RouterLink>
            </template>
          </div>
          <button type="button" class="icon-btn hamburger" :aria-expanded="mobileMenuOpen" :aria-label="mobileMenuOpen ? 'Tutup menu' : 'Buka menu'" @click="mobileMenuOpen = !mobileMenuOpen">
            <X v-if="mobileMenuOpen" :size="20" /><Menu v-else :size="20" />
          </button>
        </div>
      </div>

      <div v-if="mobileMenuOpen" class="drawer">
        <a v-for="l in navLinks" :key="l.href" :href="l.href" @click="closeMenu">{{ l.label }}</a>
        <RouterLink v-if="auth.isAuthenticated" :to="dashboardPath" class="btn btn-accent" @click="closeMenu">Ke Dashboard</RouterLink>
        <template v-else>
          <RouterLink to="/login" class="btn btn-outline" @click="closeMenu">Login</RouterLink>
          <RouterLink to="/register" class="btn btn-primary" @click="closeMenu">Register</RouterLink>
        </template>
      </div>
    </header>

    <section id="home" class="wrap hero-shell">
      <div class="hero">
        <img :src="cfg.hero.imageUrl" :alt="cfg.hero.imageAlt" class="hero-img" />
        <div class="hero-content">
          <p class="hero-badge">{{ cfg.hero.badge }}</p>
          <h1>{{ cfg.hero.title }}</h1>
          <p class="hero-sub">{{ cfg.hero.subtitle }}</p>
          <div class="hero-actions">
            <RouterLink :to="dashboardPath" class="btn btn-accent cta-btn">
              {{ auth.isAuthenticated ? 'Buka Dashboard' : cfg.hero.primaryCtaLabel }}
              <ArrowRight :size="17" />
            </RouterLink>
            <a href="#facilities" class="btn glass cta-btn">{{ cfg.hero.secondaryCtaLabel }}</a>
          </div>
        </div>
      </div>
      <dl class="stats">
        <div><dt>4 Olahraga</dt><dd>Futsal, Badminton, Basket, Voli</dd></div>
        <div><dt>06.00 – 19.00</dt><dd>Operasional setiap hari</dd></div>
        <div><dt>1 Jam / Slot</dt><dd>Anti-double-booking</dd></div>
      </dl>
    </section>

    <section id="about" class="wrap section about">
      <img :src="cfg.about.imageUrl" :alt="cfg.about.imageAlt" class="about-img" loading="lazy" />
      <div>
        <h2>{{ cfg.about.title }}</h2>
        <p class="muted">{{ cfg.about.description }}</p>
        <ul class="benefits">
          <li v-for="b in cfg.about.benefits" :key="b"><CheckCircle2 :size="19" />{{ b }}</li>
        </ul>
      </div>
    </section>

    <section id="facilities" class="wrap section">
      <div class="head">
        <h2>Empat olahraga, satu arena terpadu</h2>
        <p class="muted">Ketersediaan slot disinkronkan otomatis pada satu fasilitas fisik bersama.</p>
      </div>
      <div class="sports">
        <article v-for="sp in cfg.sports" :key="sp.name" class="sport">
          <img :src="sp.imageUrl" :alt="sp.name" loading="lazy" />
          <span class="tag">{{ sp.tag }}</span>
          <div class="sport-info">
            <h3>{{ sp.name }}</h3>
            <span class="hours"><Clock :size="13" />{{ sp.schedule }}</span>
            <p>{{ sp.description }}</p>
          </div>
        </article>
      </div>
    </section>

    <section id="how-it-works" class="band">
      <div class="wrap section">
        <div class="head">
          <h2>Lima langkah memesan lapangan</h2>
          <p class="muted">Dari masuk dengan akun BINUS hingga disetujui Facilitator.</p>
        </div>
        <ol class="steps">
          <li v-for="st in cfg.howItWorks" :key="st.step">
            <span class="num">{{ st.step }}</span>
            <h3>{{ st.title }}</h3>
            <p class="muted">{{ st.description }}</p>
          </li>
        </ol>
      </div>
    </section>

    <section class="wrap section why">
      <div>
        <h2>Jadwal tertib, latihan lebih nyaman</h2>
        <p class="muted">Alasan memesan lapangan lewat {{ cfg.brand.name }}.</p>
      </div>
      <div class="features">
        <div v-for="f in cfg.features" :key="f.key" class="feature">
          <component :is="featureIcon(f.key)" :size="24" />
          <h3>{{ f.title }}</h3>
          <p class="muted">{{ f.description }}</p>
        </div>
      </div>
    </section>

    <section class="wrap">
      <div class="cta">
        <div>
          <h2>{{ cfg.cta.title }}</h2>
          <p>{{ cfg.cta.subtitle }}</p>
        </div>
        <RouterLink :to="dashboardPath" class="btn btn-accent cta-btn">
          {{ auth.isAuthenticated ? 'Buka Dashboard' : cfg.cta.buttonLabel }}
          <ArrowRight :size="17" />
        </RouterLink>
      </div>
    </section>

    <footer id="contact" class="footer">
      <div class="wrap footer-grid">
        <div>
          <div class="brand">
            <img v-if="cfg.brand.logoUrl" :src="cfg.brand.logoUrl" alt="" class="logo" />
            <span v-else class="logo badge">{{ cfg.brand.shortCode }}</span>
            <span class="brand-name">{{ cfg.brand.name }}</span>
          </div>
          <p>{{ cfg.brand.tagline }}</p>
        </div>
        <div>
          <h4>Quick Links</h4>
          <ul>
            <li v-for="l in navLinks" :key="l.href"><a :href="l.href">{{ l.label }}</a></li>
            <li><RouterLink to="/login">Login</RouterLink></li>
            <li><RouterLink to="/register">Register</RouterLink></li>
          </ul>
        </div>
        <div>
          <h4>Contact</h4>
          <ul>
            <li><MapPin :size="15" />{{ cfg.contact.address }}</li>
            <li><Mail :size="15" />{{ cfg.contact.email }}</li>
            <li><Phone :size="15" />{{ cfg.contact.phone }}</li>
            <li><Clock :size="15" />{{ cfg.contact.hours }}</li>
          </ul>
        </div>
      </div>
      <div class="wrap copyright">{{ cfg.contact.copyright }}</div>
    </footer>
  </div>
</template>

<style scoped>
.landing { --navy: #123458; --gold: #FFD758; background: var(--color-page); color: var(--color-text); }
.wrap { width: 100%; max-width: 1200px; margin: 0 auto; padding-inline: 22px; }
.section { padding-block: 88px; }
section[id], footer[id] { scroll-margin-top: 76px; }
h1, h2, h3, h4, p { margin: 0; }
h2 { font-size: clamp(26px, 3.4vw, 38px); line-height: 1.15; letter-spacing: -0.025em; margin-bottom: 12px; }
h3 { font-size: 17px; }
.muted { color: var(--color-text-muted); font-size: 14.5px; line-height: 1.65; }
.head { max-width: 600px; margin-bottom: 40px; }

.navbar { position: sticky; top: 0; z-index: 40; background: rgba(255,255,255,.88); backdrop-filter: blur(12px); border-bottom: 1px solid var(--color-border); }
.dark .navbar { background: rgba(23,37,53,.9); }
.nav-inner { height: 100px; display: flex; align-items: center; justify-content: space-between; gap: 16px; }
.brand, .nav-actions, .desktop-auth, .nav-links { display: flex; align-items: center; gap: 10px; }
.nav-links { gap: 28px; font-size: 15px; font-weight: 500; }
.nav-links a { color: var(--color-text-muted); }
.nav-links a:hover { color: var(--color-primary); }
.logo { width: 100%; height: auto; max-width: 140px; border-radius: 10px; object-fit: cover; }
.badge { display: grid; place-items: center; background: var(--navy); color: var(--gold); font-weight: 700; }
.brand-name { font-weight: 700; }
.icon-btn { width: 38px; height: 38px; display: grid; place-items: center; border-radius: 10px; border: 1px solid var(--color-border); background: var(--color-surface); color: var(--color-text); cursor: pointer; }
.hamburger, .drawer { display: none; }

.hero-shell { padding-top: 22px; }
.hero { position: relative; isolation: isolate; overflow: hidden; border-radius: 28px; min-height: 580px; display: flex; align-items: flex-end; color: #fff; background: var(--navy); }
.hero-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: -2; }
.hero::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(75deg, rgba(10,32,57,.96) 25%, rgba(10,32,57,.45)); }
.hero-content { max-width: 720px; padding: 56px 52px 100px; }
.hero-badge { color: var(--gold); font-weight: 600; font-size: 14px; }
h1 { margin: 14px 0 18px; font-size: clamp(34px, 5.6vw, 66px); line-height: 1.04; letter-spacing: -0.035em; }
.hero-sub { max-width: 540px; font-size: 16px; line-height: 1.65; color: rgba(255,255,255,.85); }
.hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 30px; }
.cta-btn { padding: 13px 24px; font-size: 14.5px; }
.glass { color: #fff; border: 1px solid rgba(255,255,255,.35); background: rgba(255,255,255,.1); }

.stats { position: relative; display: grid; grid-template-columns: repeat(3, 1fr); margin: -50px 32px 0; padding: 24px 0; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 18px; box-shadow: var(--shadow-md); }
.stats div { padding: 0 28px; }
.stats div + div { border-left: 1px solid var(--color-border); }
.stats dt { font-size: 22px; font-weight: 700; }
.stats dd { margin: 4px 0 0; font-size: 13px; color: var(--color-text-muted); }

.about { display: grid; grid-template-columns: 1fr 1fr; gap: 64px; align-items: center; }
.about-img { width: 100%; height: 440px; object-fit: cover; border-radius: 24px; }
.benefits { list-style: none; padding: 0; margin: 28px 0 0; }
.benefits li { display: flex; gap: 12px; padding: 14px 0; border-top: 1px solid var(--color-border); font-weight: 500; font-size: 14.5px; }
.benefits svg { flex-shrink: 0; color: #10B981; }

.sports { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }
.sport { position: relative; isolation: isolate; overflow: hidden; min-height: 400px; border-radius: 20px; display: flex; align-items: flex-end; color: #fff; background: var(--navy); }
.sport > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: -2; transition: transform .4s; }
.sport:hover > img { transform: scale(1.05); }
.sport::after { content: ''; position: absolute; inset: 0; z-index: -1; background: linear-gradient(transparent 25%, rgba(8,26,47,.95) 80%); }
.tag { position: absolute; top: 14px; left: 14px; padding: 5px 12px; border-radius: 99px; background: var(--gold); color: var(--navy); font-size: 11.5px; font-weight: 700; }
.sport-info { padding: 20px; }
.sport-info h3 { font-size: 22px; }
.hours { display: flex; align-items: center; gap: 6px; margin: 6px 0 10px; color: var(--gold); font-size: 12px; }
.sport-info p { font-size: 13px; line-height: 1.6; color: rgba(255,255,255,.82); }

.band { background: var(--color-surface); border-block: 1px solid var(--color-border); }
.steps { list-style: none; padding: 0; margin: 0; display: grid; grid-template-columns: repeat(5, 1fr); gap: 20px; }
.steps li { position: relative; }
.steps li:not(:last-child)::before { content: ''; position: absolute; top: 21px; left: 56px; right: -8px; height: 2px; background: var(--color-border); }
.num { display: grid; place-items: center; width: 44px; height: 44px; margin-bottom: 18px; border-radius: 50%; background: var(--gold); color: var(--navy); font-weight: 700; }
.steps h3 { margin-bottom: 8px; font-size: 15.5px; }

.why { display: grid; grid-template-columns: .8fr 1.2fr; gap: 56px; align-items: start; }
.features { display: grid; grid-template-columns: 1fr 1fr; gap: 36px 32px; }
.feature { padding-top: 20px; border-top: 2px solid var(--color-text); }
.feature svg { color: var(--color-primary); }
.feature h3 { margin: 14px 0 8px; }

.cta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 28px; margin-bottom: 72px; padding: 52px; border-radius: 28px; background: var(--navy); color: #fff; }
.cta > div { max-width: 640px; }
.cta p { color: rgba(255,255,255,.82); line-height: 1.6; }

.footer { background: var(--color-surface); border-top: 1px solid var(--color-border); padding-block: 52px 24px; font-size: 13.5px; }
.footer-grid { display: grid; grid-template-columns: 1.3fr .7fr 1fr; gap: 32px; }
.footer p { margin-top: 14px; color: var(--color-text-muted); }
.footer h4 { margin-bottom: 14px; font-size: 14px; }
.footer ul { list-style: none; padding: 0; margin: 0; display: grid; gap: 9px; color: var(--color-text-muted); }
.footer li { display: flex; align-items: center; gap: 9px; }
.footer li svg { flex-shrink: 0; }
.copyright { margin-top: 36px; padding-top: 20px; border-top: 1px solid var(--color-border); color: var(--color-text-muted); font-size: 12.5px; }

a:focus-visible, button:focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }

@media (max-width: 1000px) {
  .nav-links, .desktop-auth { display: none; }
  .hamburger { display: grid; }
  .drawer { display: grid; gap: 10px; padding: 14px 22px 20px; border-top: 1px solid var(--color-border); background: var(--color-surface); }
  .sports { grid-template-columns: 1fr 1fr; }
  .about, .why { grid-template-columns: 1fr; gap: 36px; }
  .steps { grid-template-columns: 1fr 1fr; }
  .steps li::before { display: none; }
}
@media (max-width: 640px) {
  .section { padding-block: 60px; }
  .hero-content { padding: 36px 24px 80px; }
  .stats { grid-template-columns: 1fr; gap: 16px; margin-inline: 12px; }
  .stats div + div { border-left: 0; }
  .sports, .steps, .features, .footer-grid { grid-template-columns: 1fr; }
  .about-img { height: 280px; }
  .cta { padding: 32px 24px; }
}
@media (prefers-reduced-motion: reduce) { .sport > img { transition: none; } }
</style>
