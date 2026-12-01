import os, subprocess, pathlib, shutil, time, secrets, urllib.request, tempfile, socket, sys
scratch = tempfile.TemporaryDirectory(prefix='qazaq-qa-', dir='/tmp')
root = pathlib.Path(scratch.name)
app=root/'app'
repo=pathlib.Path(__file__).resolve().parent.parent
mysql='/Applications/MAMP/Library/bin/mysql80/bin/'
php='/Applications/XAMPP/xamppfiles/bin/php'
sock=root/'mysql.sock'
with socket.socket() as probe:
    probe.bind(('127.0.0.1', 0))
    port = str(probe.getsockname()[1])
env={**os.environ,'QAZAQ_TEST_PORT':port,'QAZAQ_TEST_ISOLATED':'yes'}
def run(cmd,**kwargs):
    return subprocess.run(cmd,check=True,**kwargs)
run([mysql+'mysqld','--no-defaults','--initialize-insecure','--basedir='+mysql+'..','--datadir='+str(root/'data'),'--log-error='+str(root/'init.log')])
with (root/'server.log').open('ab') as log:
    sqlsrv=subprocess.Popen([mysql+'mysqld','--no-defaults','--skip-networking','--mysqlx=0','--basedir='+mysql+'..','--datadir='+str(root/'data'),'--socket='+str(sock),'--pid-file='+str(root/'mysql.pid'),'--log-error='+str(root/'mysql.log')],stdout=log,stderr=log)
    web=None
    try:
        cli=[mysql+'mysql','--no-defaults','--protocol=SOCKET','--socket='+str(sock),'-uroot','--default-character-set=utf8mb4']
        for _ in range(100):
            if subprocess.run(cli+['-e','SELECT 1'],capture_output=True).returncode==0: break
            if sqlsrv.poll() is not None: raise RuntimeError('MySQL test instance failed to start')
            time.sleep(.1)
        with (repo/'database/qazaq_gundem.sql').open('rb') as data:
            run(cli,stdin=data)
        pw=secrets.token_hex(20)
        run(cli,input=(f"CREATE USER 'qa_app'@'localhost' IDENTIFIED BY '{pw}'; GRANT SELECT, INSERT, UPDATE, DELETE ON qazaq_gundem_db.* TO 'qa_app'@'localhost';").encode())
        app.mkdir()
        for name in ['public','includes','templates','tests']:
            shutil.copytree(repo/name,app/name)
        for name in ['config','storage/logs','storage/sessions']:
            (app/name).mkdir(parents=True)
        config=app/'config/config.php'
        config.write_text("<?php return ['db'=>['host'=>'localhost','username'=>'qa_app','password'=>'"+pw+"','dbname'=>'qazaq_gundem_db']];")
        config.chmod(0o600)
        runtime=[php,'-d','pdo_mysql.default_socket='+str(sock)]
        web=subprocess.Popen(runtime+['-S','127.0.0.1:'+port,'-t','public'],cwd=app,stdout=log,stderr=log)
        for _ in range(100):
            try:
                with urllib.request.urlopen('http://127.0.0.1:'+port+'/') as response:
                    if response.status==200: break
            except OSError:
                time.sleep(.1)
        run(runtime+['tests/test_public_frontend.php'],cwd=app,env=env)
        if '--editorial-only' not in sys.argv:
            run(runtime+['tests/test_backend_modules.php'],cwd=app,env=env)
            run(runtime+['tests/test_auth_system.php'],cwd=app,env=env)
            run(runtime+['tests/test_http_auth.php'],cwd=app,env=env)
            run(runtime+['tests/test_admin_workflow.php'],cwd=app,env=env)
    finally:
        for process in [web,sqlsrv]:
            if process and process.poll() is None:
                process.terminate()
                process.wait(timeout=15)
