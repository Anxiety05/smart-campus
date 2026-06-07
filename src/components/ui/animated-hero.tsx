import { useEffect, useMemo, useState } from "react";
import { motion } from "framer-motion";
import { ArrowRight, ShieldCheck } from "lucide-react";
import { Button } from "@/components/ui/button";

type HeroProps = {
  eyebrow?: string;
  prefix?: string;
  titles?: string[];
  description?: string;
  primaryAction?: string;
  secondaryAction?: string;
};

function Hero({
  eyebrow = "Platform akademik terpadu",
  prefix = "Kampus digital yang",
  titles: titleItems,
  description = "Smart Campus System menyatukan akademik, pembayaran, absensi, pengumuman, dan parkir dalam satu pengalaman kampus yang rapi.",
  primaryAction = "Masuk ke Sistem",
  secondaryAction = "Lihat Fitur",
}: HeroProps) {
  const [titleNumber, setTitleNumber] = useState(0);
  const titles = useMemo(
    () => titleItems?.length ? titleItems : ["modern", "terintegrasi", "cepat", "rapi", "efisien"],
    [titleItems]
  );

  useEffect(() => {
    const timeoutId = setTimeout(() => {
      setTitleNumber((current) => (current === titles.length - 1 ? 0 : current + 1));
    }, 2000);
    return () => clearTimeout(timeoutId);
  }, [titles.length, titleNumber]);

  return (
    <section className="relative w-full overflow-hidden bg-black text-white">
      <div className="pointer-events-none absolute inset-0 opacity-40 [background-image:linear-gradient(rgba(255,255,255,.08)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,.08)_1px,transparent_1px)] [background-size:64px_64px]" />
      <div className="relative mx-auto grid max-w-7xl gap-12 px-6 py-16 lg:grid-cols-[1.05fr_.95fr] lg:px-10 lg:py-24">
        <div className="flex flex-col justify-center">
          <div className="mb-8 inline-flex w-fit items-center gap-2 rounded-full border border-white/20 px-4 py-2 text-xs tracking-[0.18em] text-white/80">
            <ShieldCheck className="h-4 w-4" />
            {eyebrow}
          </div>
          <h1 className="max-w-4xl text-6xl font-[330] leading-none tracking-[0.04em] text-white md:text-7xl lg:text-8xl">
            <span className="block">{prefix}</span>
            <span className="relative mt-2 block h-[1.05em] overflow-hidden text-[#c1fbd4]">
              {titles.map((title, index) => (
                <motion.span
                  key={title}
                  className="absolute left-0 top-0"
                  initial={{ opacity: 0, y: 80 }}
                  transition={{ type: "spring", stiffness: 60, damping: 18 }}
                  animate={titleNumber === index ? { y: 0, opacity: 1 } : { y: titleNumber > index ? -90 : 90, opacity: 0 }}
                >
                  {title}
                </motion.span>
              ))}
            </span>
          </h1>
          <p className="mt-8 max-w-2xl text-lg font-medium leading-8 text-white/70 md:text-xl">
            {description}
          </p>
          <div className="mt-10 flex flex-wrap gap-3">
            <Button variant="outline-on-dark" size="lg">{secondaryAction}</Button>
            <Button variant="aloe-pill" size="lg">{primaryAction}<ArrowRight className="ml-2 h-4 w-4" /></Button>
          </div>
        </div>
        <div className="relative min-h-[420px] rounded-t-[28px] border border-white/10 bg-[#0a0a0a] p-4 shadow-[inset_0_1px_0_rgba(255,255,255,.08)]">
          <div className="grid h-full grid-cols-6 grid-rows-6 gap-3">
            <div className="col-span-4 row-span-3 rounded-2xl border border-white/10 bg-white/[.04] p-5">
              <div className="mb-8 h-3 w-28 rounded-full bg-white/20" />
              <div className="h-20 rounded-xl bg-[#c1fbd4]" />
            </div>
            <div className="col-span-2 row-span-2 rounded-2xl border border-white/10 bg-white/[.04]" />
            <div className="col-span-2 row-span-2 rounded-2xl border border-white/10 bg-white/[.08]" />
            <div className="col-span-3 row-span-3 rounded-2xl border border-white/10 bg-white/[.04] p-5">
              <div className="space-y-3">
                <div className="h-3 rounded-full bg-white/20" />
                <div className="h-3 w-4/5 rounded-full bg-white/20" />
                <div className="h-3 w-3/5 rounded-full bg-white/20" />
              </div>
            </div>
            <div className="col-span-3 row-span-2 rounded-2xl border border-white/10 bg-[#1e2c31]" />
            <div className="col-span-6 row-span-1 rounded-2xl border border-white/10 bg-white/[.04]" />
          </div>
        </div>
      </div>
    </section>
  );
}

export { Hero };
