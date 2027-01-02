"""Build the shared storefront assets on top of the verified 6.3.1 files."""
from pathlib import Path
src = Path('before')
dest = Path('web/v6-0')
css = (src / 'layout.css').read_text()
js = (src / 'layout.js').read_text()
marker = '/* FinalVit 6.3.1 · same product surfaces'
assert css.count(marker) == 1 and js.count('FinalVit · 6.3.1') == 2
pre = css[:css.index(marker)]
cards = Path('cards.css').read_text()
assert '6.3.2' in cards and 'data-design' not in cards
# Keep the masthead and footer on their original paper tint.
pre = pre.replace('--paper:#fbfaf4', '--paper:var(--fv-paper)').replace('background:#fbfaf4', 'background:var(--fv-paper)')
pre = pre.replace('--line:#dedfd1', '--line:#deded3')
pre = pre.replace('background:var(--fv-paper);color:#fffdf1', 'background:#fbfaf4;color:#fffdf1')
css = pre + cards
for old in ('#dce4d4', '#5c7457', '#9aab92', '#53684628'):
    assert old not in css.lower()
(dest / 'layout.css').write_text(css)
(dest / 'layout.js').write_text(js.replace('FinalVit · 6.3.1','FinalVit · 6.3.2'))
