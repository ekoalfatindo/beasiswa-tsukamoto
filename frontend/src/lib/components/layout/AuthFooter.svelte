<script>
  import { FOOTER } from '../../constants/footer.js'

  const { title, description, attribution, usage, copyright } = FOOTER.auth
</script>

<footer class="border-t border-line/60 pt-5 text-center">
  <p class="text-sm font-extrabold tracking-tight text-ink">{title}</p>
  <p class="mx-auto mt-1.5 max-w-[340px] text-[11px] leading-relaxed text-muted">{description}</p>
  <p class="mt-3 text-[11px] font-semibold text-secondary">{attribution}</p>
  <p class="mt-1 text-[10px] font-medium tracking-wide text-muted">{usage}</p>
  <p class="mt-2 text-[10px] leading-relaxed text-muted/80">{copyright}</p>
</footer>
