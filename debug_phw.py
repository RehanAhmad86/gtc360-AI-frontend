with open('portfolio_index.html', 'r', encoding='utf-8') as f:
    html = f.read()

import re
idx = html.find('class="phw"')
print("Found class phw at index:", idx)
if idx != -1:
    snippet = html[idx-20:idx+250]
    print("Snippet around phw:")
    print(snippet)

end_idx = html.find('</div>', idx)
print("End of phw tag at:", end_idx)
print("Content of phw tag (start and end):")
print(html[idx:idx+100])
print(html[end_idx-100:end_idx+6])
