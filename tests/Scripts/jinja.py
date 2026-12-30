"""Fill in a fixture written with Jinja."""

import json
import sys
from pathlib import Path

from jinja2 import Environment

fixture = Path(sys.argv[1])
data = json.loads(fixture.with_suffix('.json').read_text(encoding='utf-8'))
template = Environment(autoescape=True).from_string(fixture.read_text(encoding='utf-8'))

sys.stdout.buffer.write(template.render(data).encode('utf-8'))
