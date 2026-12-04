from aiosmtpd.controller import Controller
from email import policy
from email.parser import BytesParser
from pathlib import Path
import json
import os
import time
class Mailbox:
    async def handle_DATA(self, server, session, envelope):
        message = BytesParser(policy=policy.default).parsebytes(envelope.content)
        body = message.get_body(preferencelist=('plain',))
        with Path(os.environ['SINICHI_SMOKE_MAILBOX']).open('a') as f:
            print(json.dumps({'to': envelope.rcpt_tos, 'body': body.get_content()}), file=f)
        return '250 Recorded for local test'
controller = Controller(Mailbox(), hostname='127.0.0.1', port=25260)
controller.start()
while True:
    time.sleep(1)
