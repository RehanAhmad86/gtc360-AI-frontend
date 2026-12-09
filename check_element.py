import subprocess, json, os

script = """
const phw = document.querySelector('.phw');
const img = document.querySelector('.phw img');
const body = document.body;
const info = {
  bodyClass: body.className,
  phwRect: phw ? phw.getBoundingClientRect() : null,
  phwDisplay: phw ? getComputedStyle(phw).display : null,
  phwOpacity: phw ? getComputedStyle(phw).opacity : null,
  imgRect: img ? img.getBoundingClientRect() : null,
  imgDisplay: img ? getComputedStyle(img).display : null,
  imgOpacity: img ? getComputedStyle(img).opacity : null,
  imgNaturalWidth: img ? img.naturalWidth : null,
  imgNaturalHeight: img ? img.naturalHeight : null,
  imgSrcPrefix: img ? img.src.substring(0, 50) : null
};
console.log('EVAL_INFO:' + JSON.stringify(info));
"""

# We can run chrome with --dump-dom or with a small node script using puppeteer or cdp
# Or we can simply inject the script into the html temporarily to log to console, and run chrome with --enable-logging!
