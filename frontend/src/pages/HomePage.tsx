import {
  ArrowLeft,
  BadgeCheck,
  Building2,
  Cpu,
  Factory,
  MapPinned,
  PlugZap,
  ShieldCheck,
  Users,
  Wrench
} from 'lucide-react';
import type React from 'react';
import { cn } from '../lib/cn';

// Home page only (other pages come later).
// This file is intentionally self-contained while keeping UI building blocks reusable.

type NavItem = { label: string; href: string };

const nav: NavItem[] = [
  { label: 'مزیت‌ها', href: '#why' },
  { label: 'محصولات', href: '#products' },
  { label: 'فرآیند اجرا', href: '#how' },
  { label: 'کاربردها', href: '#usecases' },
  { label: 'استانداردها', href: '#standards' },
  { label: 'تماس', href: '#contact' }
];

function Container(props: React.PropsWithChildren<{ className?: string }>) {
  return (
    <div className={cn('mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8', props.className)}>
      {props.children}
    </div>
  );
}

function Button(
  props: React.PropsWithChildren<{
    as?: 'a' | 'button';
    href?: string;
    onClick?: () => void;
    variant?: 'primary' | 'secondary' | 'ghost';
    className?: string;
    type?: 'button' | 'submit' | 'reset';
  }>
) {
  const base =
    'inline-flex items-center justify-center gap-2 rounded-full px-5 py-3 text-sm font-semibold transition will-change-transform focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan/70 focus-visible:ring-offset-0 disabled:opacity-60';

  const variants: Record<NonNullable<typeof props.variant>, string> = {
    primary:
      'bg-gradient-to-l from-brand-green to-brand-cyan text-ink-950 shadow-[0_10px_30px_rgba(34,211,238,0.18)] hover:-translate-y-0.5 hover:shadow-[0_18px_55px_rgba(0,255,136,0.14)]',
    secondary:
      'bg-white/5 text-slate-50 ring-1 ring-white/10 hover:bg-white/8 hover:ring-white/15',
    ghost: 'text-slate-100/80 hover:text-slate-50 hover:bg-white/5'
  };

  const cls = cn(base, variants[props.variant ?? 'primary'], props.className);

  if (props.as === 'a') {
    return (
      <a className={cls} href={props.href}>
        {props.children}
      </a>
    );
  }

  return (
    <button className={cls} onClick={props.onClick} type={props.type ?? 'button'}>
      {props.children}
    </button>
  );
}

function SectionHeader(props: { eyebrow: string; title: string; desc: string }) {
  return (
    <header className="mb-8">
      <p className="text-xs font-semibold tracking-wide text-brand-cyan/90">{props.eyebrow}</p>
      <h2 className="mt-3 text-2xl font-extrabold leading-relaxed text-slate-50 sm:text-3xl">
        {props.title}
      </h2>
      <p className="mt-3 max-w-3xl text-sm leading-7 text-slate-100/70 sm:text-base">
        {props.desc}
      </p>
    </header>
  );
}

function GlassCard(
  props: React.PropsWithChildren<{ className?: string; as?: 'div' | 'article' }>
) {
  const Comp = props.as ?? 'div';
  return (
    <Comp
      className={cn(
        'rounded-xl2 border border-white/10 bg-white/5 p-6 shadow-glow backdrop-blur-xl',
        'transition hover:-translate-y-1 hover:border-white/15 hover:bg-white/6',
        props.className
      )}
    >
      {props.children}
    </Comp>
  );
}

function SiteHeader() {
  return (
    <div className="sticky top-0 z-40 border-b border-white/10 bg-ink-950/70 backdrop-blur-xl">
      <Container className="py-4">
        <div className="flex items-center justify-between gap-3">
          <a href="#top" className="flex items-center gap-3">
            <div className="grid h-10 w-10 place-items-center rounded-xl bg-white/5 ring-1 ring-white/10">
              <PlugZap className="h-5 w-5 text-brand-cyan" />
            </div>
            <div className="leading-tight">
              <div className="text-sm font-extrabold tracking-wide">AALA ENERGY</div>
              <div className="text-xs text-slate-100/60">EV Charging Infrastructure</div>
            </div>
          </a>

          <nav className="hidden items-center gap-1 lg:flex" aria-label="Primary">
            {nav.map(item => (
              <a
                key={item.href}
                href={item.href}
                className="rounded-full px-4 py-2 text-sm text-slate-100/70 transition hover:bg-white/5 hover:text-slate-50"
              >
                {item.label}
              </a>
            ))}
          </nav>

          <div className="flex items-center gap-2">
            <Button as="a" href="#contact" className="hidden sm:inline-flex">
              درخواست مشاوره
              <ArrowLeft className="h-4 w-4" />
            </Button>
            <Button as="a" href="#products" variant="secondary" className="sm:hidden">
              محصولات
            </Button>
          </div>
        </div>
      </Container>
    </div>
  );
}

function Hero() {
  return (
    <section id="top" className="relative overflow-hidden py-14 sm:py-16 lg:py-20">
      <div className="pointer-events-none absolute inset-0 opacity-70">
        <div className="absolute -top-40 left-0 h-[520px] w-[520px] rounded-full bg-brand-cyan/20 blur-3xl" />
        <div className="absolute -top-32 right-[-120px] h-[520px] w-[520px] rounded-full bg-brand-green/15 blur-3xl" />
      </div>

      <Container>
        <div className="grid items-center gap-10 lg:grid-cols-12">
          <div className="lg:col-span-7">
            <p className="inline-flex items-center gap-2 rounded-full bg-white/5 px-4 py-2 text-xs font-semibold text-slate-100/70 ring-1 ring-white/10">
              <ShieldCheck className="h-4 w-4 text-brand-green" />
              طراحی سازمانی، مقیاس‌پذیر، مطابق استاندارد
            </p>

            <h1 className="mt-6 text-3xl font-extrabold leading-[1.7] text-slate-50 sm:text-4xl lg:text-5xl">
              زیرساخت شارژ خودروهای برقی
              <span className="mt-3 block bg-gradient-to-l from-brand-green to-brand-cyan bg-clip-text text-transparent">
                برای شهرها و کسب‌وکارها
              </span>
            </h1>

            <p className="mt-5 max-w-2xl text-sm leading-8 text-slate-100/70 sm:text-base">
              اعلا انرژی مجموعه‌ای کامل از شارژرهای <strong className="text-slate-100">AC/DC</strong>،
              سامانه مدیریت شارژ (CMS)، <strong className="text-slate-100">RFID</strong> و شبکه شارژ را برای
              سازمان‌ها، شهرداری‌ها، سرمایه‌گذاران و مالکین املاک تجاری ارائه می‌کند.
            </p>

            <div className="mt-8 flex flex-wrap gap-3">
              <Button as="a" href="#contact">
                درخواست مشاوره
                <ArrowLeft className="h-4 w-4" />
              </Button>
              <Button as="a" href="#products" variant="secondary">
                مشاهده محصولات
              </Button>
              <Button as="a" href="#standards" variant="ghost">
                استانداردها و گواهی‌ها
              </Button>
            </div>

            <div className="mt-10 grid gap-3 sm:grid-cols-3">
              <GlassCard className="p-4">
                <div className="text-xs text-slate-100/60">توان</div>
                <div className="mt-1 text-lg font-extrabold text-slate-50">۷٫۴kW تا ۳۵۰kW</div>
              </GlassCard>
              <GlassCard className="p-4">
                <div className="text-xs text-slate-100/60">پروتکل</div>
                <div className="mt-1 text-lg font-extrabold text-slate-50">OCPP 1.6 / 2.0</div>
              </GlassCard>
              <GlassCard className="p-4">
                <div className="text-xs text-slate-100/60">مدیریت</div>
                <div className="mt-1 text-lg font-extrabold text-slate-50">Cloud + Analytics</div>
              </GlassCard>
            </div>
          </div>

          <div className="lg:col-span-5">
            <GlassCard className="relative overflow-hidden p-0">
              <div className="absolute inset-0 bg-gradient-to-tr from-brand-cyan/10 via-transparent to-brand-green/10" />
              <div className="relative p-6">
                <div className="flex items-start justify-between gap-3">
                  <div>
                    <div className="text-sm font-bold">نمای کلی راهکار</div>
                    <div className="mt-1 text-xs text-slate-100/60">
                      مخصوص شبکه‌های شهری، سازمانی و پروژه‌های سرمایه‌گذاری
                    </div>
                  </div>
                  <span className="rounded-full bg-brand-cyan/15 px-3 py-1 text-xs font-semibold text-brand-cyan ring-1 ring-brand-cyan/20">
                    High-Tech
                  </span>
                </div>

                <div className="mt-6 grid gap-3">
                  {[
                    {
                      icon: <Cpu className="h-5 w-5 text-brand-cyan" />,
                      title: 'CMS و داشبورد فارسی',
                      desc: 'کنترل کاربران، تعرفه‌ها، گزارش‌گیری و مانیتورینگ لحظه‌ای.'
                    },
                    {
                      icon: <BadgeCheck className="h-5 w-5 text-brand-green" />,
                      title: 'کیفیت و استاندارد',
                      desc: 'طراحی مطابق IEC 61851 و بهترین‌رویّه‌های عملیاتی.'
                    },
                    {
                      icon: <Wrench className="h-5 w-5 text-slate-100" />,
                      title: 'استقرار و نگهداری',
                      desc: 'نصب، راه‌اندازی، آموزش و سرویس‌های پیشگیرانه.'
                    }
                  ].map(item => (
                    <div
                      key={item.title}
                      className="flex gap-3 rounded-xl bg-black/20 p-4 ring-1 ring-white/10"
                    >
                      <div className="mt-0.5 grid h-9 w-9 place-items-center rounded-lg bg-white/5 ring-1 ring-white/10">
                        {item.icon}
                      </div>
                      <div>
                        <div className="text-sm font-bold">{item.title}</div>
                        <div className="mt-1 text-xs leading-6 text-slate-100/65">{item.desc}</div>
                      </div>
                    </div>
                  ))}
                </div>

                <div className="mt-6 rounded-xl bg-white/5 p-4 ring-1 ring-white/10">
                  <div className="text-xs text-slate-100/60">پیشنهاد برای شروع</div>
                  <div className="mt-1 text-sm font-semibold">
                    یک جلسه امکان‌سنجی ۲۰ دقیقه‌ای (آنلاین/حضوری)
                  </div>
                  <div className="mt-3">
                    <Button as="a" href="#contact" className="w-full">
                      رزرو مشاوره
                      <ArrowLeft className="h-4 w-4" />
                    </Button>
                  </div>
                </div>
              </div>
            </GlassCard>
          </div>
        </div>
      </Container>
    </section>
  );
}

function Why() {
  const items = [
    {
      icon: <ShieldCheck className="h-5 w-5 text-brand-green" />,
      title: 'امنیت و پایداری سازمانی',
      desc: 'طراحی مبتنی بر مانیتورینگ، ثبت رخداد، کنترل دسترسی و قابلیت توسعه در مقیاس شبکه.'
    },
    {
      icon: <Cpu className="h-5 w-5 text-brand-cyan" />,
      title: 'مدیریت هوشمند انرژی',
      desc: 'Load Management، گزارش‌گیری مالی/عملیاتی و داده‌های زنده برای تصمیم‌سازی.'
    },
    {
      icon: <Users className="h-5 w-5 text-slate-50" />,
      title: 'تجربه کاربری حرفه‌ای',
      desc: 'UX ساده برای راننده و اپراتور؛ مسیر پرداخت/احراز هویت قابل سفارشی‌سازی.'
    },
    {
      icon: <Wrench className="h-5 w-5 text-slate-50" />,
      title: 'پشتیبانی و عملیات',
      desc: 'نصب، آموزش و سرویس‌های نگهداری پیشگیرانه برای کاهش Downtime.'
    }
  ];

  return (
    <section id="why" className="py-14">
      <Container>
        <SectionHeader
          eyebrow="WHY AALA ENERGY"
          title="راهکاری که اعتماد سازمانی می‌سازد"
          desc="برای شبکه‌های شهری و پروژه‌های تجاری، صرفاً «شارژر» کافی نیست؛ شما به معماری عملیاتی، نرم‌افزار مدیریت و پشتیبانی قابل اتکا نیاز دارید."
        />

        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {items.map(item => (
            <GlassCard key={item.title} as="article">
              <div className="grid h-10 w-10 place-items-center rounded-xl bg-white/5 ring-1 ring-white/10">
                {item.icon}
              </div>
              <h3 className="mt-4 text-sm font-extrabold">{item.title}</h3>
              <p className="mt-2 text-xs leading-6 text-slate-100/65">{item.desc}</p>
            </GlassCard>
          ))}
        </div>
      </Container>
    </section>
  );
}

function Products() {
  const items = [
    {
      icon: <PlugZap className="h-5 w-5 text-brand-cyan" />,
      title: 'شارژرهای AC (وال‌باکس/سازمانی)',
      points: ['۷٫۴ تا ۲۲ کیلووات', 'مدیریت بار و زمان‌بندی', 'مناسب مجتمع‌ها و پارکینگ‌های سازمانی']
    },
    {
      icon: <ZapIcon />,
      title: 'شارژرهای DC (سریع و فوق‌سریع)',
      points: ['۵۰، ۱۲۰، ۳۵۰ کیلووات', 'مناسب بزرگراه/هاب شهری', 'آماده یکپارچه‌سازی پرداخت و تعرفه']
    },
    {
      icon: <Cpu className="h-5 w-5 text-brand-green" />,
      title: 'نرم‌افزار CMS + شبکه + RFID',
      points: ['داشبورد فارسی', 'OCPP 1.6J / 2.0.1', 'مدیریت کاربران، کیف پول، گزارش و API']
    }
  ];

  return (
    <section id="products" className="py-14">
      <Container>
        <SectionHeader
          eyebrow="PRODUCTS"
          title="محصولات و پلتفرم نرم‌افزاری"
          desc="معماری ماژولار: از یک شارژر تک‌نقطه‌ای تا شبکه چندشهری با کنترل مرکزی و گزارش‌گیری دقیق."
        />

        <div className="grid gap-4 lg:grid-cols-3">
          {items.map(item => (
            <GlassCard key={item.title} as="article" className="relative overflow-hidden">
              <div className="pointer-events-none absolute inset-0 opacity-60">
                <div className="absolute -top-24 left-0 h-56 w-56 rounded-full bg-brand-cyan/15 blur-3xl" />
              </div>
              <div className="relative">
                <div className="grid h-10 w-10 place-items-center rounded-xl bg-white/5 ring-1 ring-white/10">
                  {item.icon}
                </div>
                <h3 className="mt-4 text-sm font-extrabold">{item.title}</h3>
                <ul className="mt-3 space-y-2 text-xs leading-6 text-slate-100/70">
                  {item.points.map(p => (
                    <li key={p} className="flex gap-2">
                      <span className="mt-2 h-1.5 w-1.5 rounded-full bg-brand-green" />
                      <span>{p}</span>
                    </li>
                  ))}
                </ul>
                <div className="mt-5">
                  <Button as="a" href="#contact" variant="secondary" className="w-full">
                    دریافت پیشنهاد فنی
                    <ArrowLeft className="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </GlassCard>
          ))}
        </div>
      </Container>
    </section>
  );
}

function HowItWorks() {
  const steps = [
    {
      n: '01',
      title: 'امکان‌سنجی و طراحی',
      desc: 'بازدید فنی، بررسی ظرفیت برق، انتخاب توان و معماری، برآورد CAPEX/OPEX.'
    },
    {
      n: '02',
      title: 'استقرار تجهیزات',
      desc: 'نصب شارژرها، اجرای زیرساخت برق/شبکه و تست‌های ایمنی و کارکردی.'
    },
    {
      n: '03',
      title: 'راه‌اندازی CMS و یکپارچه‌سازی',
      desc: 'تعریف کاربران/تعرفه، اتصال به پرداخت/هویت، اتصال OCPP و داشبورد.'
    },
    {
      n: '04',
      title: 'عملیات و بهینه‌سازی',
      desc: 'مانیتورینگ، پشتیبانی، گزارش‌های دوره‌ای و بهینه‌سازی درآمد/دسترس‌پذیری.'
    }
  ];

  return (
    <section id="how" className="py-14">
      <Container>
        <SectionHeader
          eyebrow="HOW IT WORKS"
          title="از طراحی تا بهره‌برداری"
          desc="فرآیند اجرایی شفاف و قابل اندازه‌گیری برای کاهش ریسک و زمان استقرار."
        />

        <div className="grid gap-4 lg:grid-cols-4">
          {steps.map(s => (
            <GlassCard key={s.n} className="relative">
              <div className="absolute left-5 top-5 text-xs font-bold text-brand-green/60">{s.n}</div>
              <h3 className="text-sm font-extrabold">{s.title}</h3>
              <p className="mt-2 text-xs leading-6 text-slate-100/65">{s.desc}</p>
            </GlassCard>
          ))}
        </div>
      </Container>
    </section>
  );
}

function UseCases() {
  const items = [
    {
      icon: <Building2 className="h-5 w-5 text-brand-cyan" />,
      title: 'مراکز تجاری و املاک',
      desc: 'افزایش ماندگاری مشتری، سرویس VIP، گزارش‌گیری درآمد و مدیریت ظرفیت پارکینگ.'
    },
    {
      icon: <MapPinned className="h-5 w-5 text-brand-green" />,
      title: 'شهرداری و شهر هوشمند',
      desc: 'شبکه شارژ محله‌ای/منطقه‌ای، مدیریت اپراتوری و نظارت عملیاتی در مقیاس شهر.'
    },
    {
      icon: <Factory className="h-5 w-5 text-slate-50" />,
      title: 'ناوگان و لجستیک',
      desc: 'شارژ برنامه‌ریزی‌شده، محدودیت دسترسی، گزارش مصرف و کنترل هزینه ناوگان.'
    },
    {
      icon: <Users className="h-5 w-5 text-slate-50" />,
      title: 'مجتمع‌های مسکونی',
      desc: 'سهمیه‌بندی و مدیریت بار، احراز هویت ساکنین، صورتحساب‌گیری شفاف.'
    }
  ];

  return (
    <section id="usecases" className="py-14">
      <Container>
        <SectionHeader
          eyebrow="USE CASES"
          title="پروژه‌ها و سناریوهای اجرا"
          desc="راهکارهای ما برای مالکین دارایی، اپراتورها و بهره‌برداران طراحی شده تا هم تجربه کاربری بهتر شود و هم اقتصاد پروژه قابل دفاع باشد."
        />

        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {items.map(item => (
            <GlassCard key={item.title} as="article">
              <div className="grid h-10 w-10 place-items-center rounded-xl bg-white/5 ring-1 ring-white/10">
                {item.icon}
              </div>
              <h3 className="mt-4 text-sm font-extrabold">{item.title}</h3>
              <p className="mt-2 text-xs leading-6 text-slate-100/65">{item.desc}</p>
            </GlassCard>
          ))}
        </div>
      </Container>
    </section>
  );
}

function Standards() {
  const tags = [
    'IEC 61851',
    'IEC 62196',
    'OCPP 1.6J',
    'OCPP 2.0.1',
    'CE (مطابق الزامات)',
    'امنیت عملیاتی و ثبت رخداد'
  ];

  return (
    <section id="standards" className="py-14">
      <Container>
        <SectionHeader
          eyebrow="STANDARDS"
          title="استانداردها و انطباق"
          desc="برای پروژه‌های سازمانی، سازگاری استاندارد و قابلیت ممیزی اهمیت حیاتی دارد. اینجا چارچوبی که با آن طراحی می‌کنیم را می‌بینید."
        />

        <div className="grid gap-4 lg:grid-cols-12">
          <div className="lg:col-span-7">
            <GlassCard>
              <div className="flex items-start gap-3">
                <div className="grid h-10 w-10 place-items-center rounded-xl bg-white/5 ring-1 ring-white/10">
                  <BadgeCheck className="h-5 w-5 text-brand-green" />
                </div>
                <div>
                  <h3 className="text-sm font-extrabold">طراحی استانداردمحور</h3>
                  <p className="mt-2 text-xs leading-6 text-slate-100/65">
                    پلتفرم اعلا انرژی برای اتصال‌پذیری بین‌المللی، توسعه‌پذیری در آینده و کاهش ریسک قفل‌شدن به
                    یک vendor طراحی شده است.
                  </p>
                </div>
              </div>

              <div className="mt-5 flex flex-wrap gap-2">
                {tags.map(t => (
                  <span
                    key={t}
                    className="inline-flex items-center gap-2 rounded-full bg-white/5 px-3 py-1.5 text-xs font-semibold text-slate-100/75 ring-1 ring-white/10"
                  >
                    <span className="h-1.5 w-1.5 rounded-full bg-brand-cyan" />
                    {t}
                  </span>
                ))}
              </div>
            </GlassCard>
          </div>

          <div className="lg:col-span-5">
            <GlassCard>
              <h3 className="text-sm font-extrabold">برای RFP و مناقصه</h3>
              <p className="mt-2 text-xs leading-6 text-slate-100/65">
                اگر برای پروژه‌تان نیاز به مستندات فنی، BOM، دیاگرام معماری و پاسخ به سوالات استاندارد دارید،
                تیم ما آماده ارائه پکیج کامل RFP است.
              </p>
              <div className="mt-5">
                <Button as="a" href="#contact" className="w-full">
                  دریافت مستندات فنی
                  <ArrowLeft className="h-4 w-4" />
                </Button>
              </div>
            </GlassCard>
          </div>
        </div>
      </Container>
    </section>
  );
}

function Contact() {
  return (
    <section id="contact" className="py-14">
      <Container>
        <SectionHeader
          eyebrow="CONTACT"
          title="درخواست مشاوره و برآورد اولیه"
          desc="فرم کوتاه زیر را تکمیل کنید تا تیم فنی اعلا انرژی برای امکان‌سنجی و پیشنهاد راهکار با شما تماس بگیرد."
        />

        <div className="grid gap-4 lg:grid-cols-12">
          <GlassCard className="lg:col-span-7">
            {/* Note: This is UI-first. Hook up to your backend endpoint when ready. */}
            <form
              className="grid gap-3"
              onSubmit={e => {
                e.preventDefault();
                // Placeholder: integrate with your API (e.g. submit_form.php) via fetch.
                alert('درخواست شما ثبت شد (دمو).');
              }}
            >
              <div className="grid gap-3 sm:grid-cols-2">
                <Field label="نام و نام خانوادگی" name="fullName" placeholder="مثلاً: علی رضایی" required />
                <Field
                  label="شماره تماس"
                  name="phone"
                  placeholder="۰۹۱۲۱۲۳۴۵۶۷"
                  inputMode="tel"
                  required
                />
              </div>
              <div className="grid gap-3 sm:grid-cols-2">
                <Field label="سازمان / شرکت" name="org" placeholder="مثلاً: شهرداری منطقه ..." />
                <Field label="شهر / استان" name="province" placeholder="مثلاً: تهران" />
              </div>
              <Field
                label="شرح نیاز"
                name="message"
                placeholder="مثلاً: ۱۰ نقطه AC برای پارکینگ + ۱ دستگاه DC 120kW + CMS"
                as="textarea"
              />

              <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                <Button type="submit">ارسال درخواست</Button>
                <span className="text-xs text-slate-100/55">
                  با ارسال فرم، با سیاست حفظ حریم خصوصی موافقت می‌کنید.
                </span>
              </div>
            </form>
          </GlassCard>

          <div className="lg:col-span-5">
            <GlassCard>
              <h3 className="text-sm font-extrabold">اطلاعات تماس</h3>
              <ul className="mt-4 space-y-3 text-xs leading-6 text-slate-100/70">
                <li className="flex items-start gap-2">
                  <span className="mt-2 h-1.5 w-1.5 rounded-full bg-brand-green" />
                  <span>
                    <strong className="text-slate-100">تلفن:</strong> ۵۸۶۳۵
                  </span>
                </li>
                <li className="flex items-start gap-2">
                  <span className="mt-2 h-1.5 w-1.5 rounded-full bg-brand-cyan" />
                  <span>
                    <strong className="text-slate-100">ایمیل:</strong> info@aalaenergy.com
                  </span>
                </li>
                <li className="flex items-start gap-2">
                  <span className="mt-2 h-1.5 w-1.5 rounded-full bg-brand-cyan" />
                  <span>
                    <strong className="text-slate-100">آدرس:</strong> تهران، خیابان شهید مطهری، خیابان فجر،
                    کوچه شهید نظری، پلاک ۷
                  </span>
                </li>
                <li className="flex items-start gap-2">
                  <span className="mt-2 h-1.5 w-1.5 rounded-full bg-brand-green" />
                  <span>
                    <strong className="text-slate-100">ساعات کاری:</strong> شنبه تا چهارشنبه ۹ الی ۱۸
                  </span>
                </li>
              </ul>

              <div className="mt-6 rounded-xl bg-white/5 p-4 ring-1 ring-white/10">
                <div className="text-xs text-slate-100/60">برای پروژه‌های سازمانی</div>
                <div className="mt-1 text-sm font-semibold">ارسال RFP / RFI و دریافت پاسخ فنی</div>
                <div className="mt-3">
                  <Button as="a" href="mailto:info@aalaenergy.com" variant="secondary" className="w-full">
                    ارسال ایمیل
                    <ArrowLeft className="h-4 w-4" />
                  </Button>
                </div>
              </div>
            </GlassCard>
          </div>
        </div>
      </Container>
    </section>
  );
}

function SiteFooter() {
  return (
    <footer className="border-t border-white/10 py-10">
      <Container>
        <div className="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
          <div className="text-xs text-slate-100/60">
            <div className="font-semibold text-slate-100">Aala Energy</div>
            <div className="mt-1">© {new Date().getFullYear()} — اتصال آینده حمل‌ونقل الکتریکی</div>
          </div>

          <div className="flex flex-wrap gap-3">
            {nav.map(i => (
              <a
                key={i.href}
                href={i.href}
                className="text-xs text-slate-100/60 hover:text-slate-50"
              >
                {i.label}
              </a>
            ))}
          </div>
        </div>
      </Container>
    </footer>
  );
}

function Field(
  props: {
    label: string;
    name: string;
    placeholder?: string;
    required?: boolean;
    inputMode?: React.HTMLAttributes<HTMLInputElement>['inputMode'];
    as?: 'input' | 'textarea';
  } & React.InputHTMLAttributes<HTMLInputElement>
) {
  const { label, as, name, placeholder, required, inputMode, ...rest } = props;
  const common =
    'w-full rounded-xl border border-white/10 bg-black/25 px-4 py-3 text-sm text-slate-50 placeholder:text-slate-100/40 outline-none transition focus:border-brand-cyan/40 focus:ring-2 focus:ring-brand-cyan/20';

  return (
    <label className="grid gap-2">
      <span className="text-xs font-semibold text-slate-100/70">
        {label}
        {required ? <span className="text-brand-cyan"> *</span> : null}
      </span>
      {as === 'textarea' ? (
        <textarea
          className={cn(common, 'min-h-28 resize-y')}
          name={name}
          placeholder={placeholder}
          required={required}
        />
      ) : (
        <input
          className={common}
          name={name}
          placeholder={placeholder}
          required={required}
          inputMode={inputMode}
          {...rest}
        />
      )}
    </label>
  );
}

function ZapIcon() {
  // small wrapper to keep imports clean
  return <PlugZap className="h-5 w-5 text-brand-cyan" />;
}

export function HomePage() {
  return (
    <div>
      <SiteHeader />
      <main>
        <Hero />
        <Why />
        <Products />
        <HowItWorks />
        <UseCases />
        <Standards />
        <Contact />
      </main>
      <SiteFooter />
    </div>
  );
}
