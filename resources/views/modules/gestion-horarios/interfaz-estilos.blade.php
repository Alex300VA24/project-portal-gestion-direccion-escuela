<style>
.gh-interface-breadcrumb{display:flex;flex-wrap:wrap;align-items:center;gap:.45rem;font-size:.85rem;margin:0 0 1.25rem;color:var(--gh-ui-muted,#526176);line-height:1.5}
.gh-interface-breadcrumb a{color:var(--portal-green-dark,#09613f);text-decoration:underline;text-underline-offset:2px}
.gh-interface-heading{display:flex;align-items:center;gap:.85rem;margin:0 0 1.5rem;padding:0 0 .8rem;position:relative;min-width:0}
.gh-interface-heading:after{content:'';position:absolute;left:0;bottom:0;width:3rem;height:3px;background:#bd973d}
.gh-interface-heading h1{margin:0;font-size:clamp(1.65rem,2.6vw,2.35rem);line-height:1.2;overflow-wrap:anywhere}
.gh-interface-heading-icon{display:grid;place-items:center;width:3rem;height:3rem;flex:0 0 3rem;border-radius:9px;background:var(--gh-ui-soft,#e9e9e9);color:inherit}
.gh-interface-icon{display:inline-block;vertical-align:middle;flex-shrink:0}
.gh-resource-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem;align-items:stretch}
.gh-ui .gh-resource-grid>a.gh-resource-card{display:flex;flex-direction:column;align-items:flex-start;gap:.5rem;padding:1.25rem;margin:0;min-height:9rem;box-sizing:border-box;text-decoration:none;color:inherit;min-width:0}
.gh-resource-card h2{display:flex;align-items:center;gap:.65rem;margin:0;line-height:1.3}
.gh-resource-card p{margin:0;line-height:1.5;overflow-wrap:anywhere}
.gh-resource-card:hover{border-color:var(--gh-ui-accent,#09613f)}
.gh-ui.gh-interface-page{width:100%;max-width:96rem;min-width:0;margin:0 auto;padding:1.5rem;box-sizing:border-box}
.gh-plan-etapas .gh-interface-icon{width:18px;height:18px}
@@media(max-width:850px){.gh-resource-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@@media(max-width:540px){.gh-resource-grid{grid-template-columns:minmax(0,1fr)}.gh-interface-heading-icon{width:2.5rem;height:2.5rem;flex-basis:2.5rem}}
</style>