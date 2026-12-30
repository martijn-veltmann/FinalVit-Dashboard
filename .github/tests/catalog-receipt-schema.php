<?php
declare(strict_types=1);
// Both the ordinary recovery tests and the isolated restart server use these exact InnoDB tables.
if(PHP_SAPI!=='cli'||getenv('CI')!=='true'||getenv('GITHUB_ACTIONS')!=='true')exit(1);

function test_resume_schema(PDO $db,array &$drop):void{
    verify(!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Disposable schema only');
    // One fixture row bound at start. The commit counter is transactional, including in child processes.
    $db->exec('CREATE TABLE ci_resume_proof (id INT PRIMARY KEY,stamp CHAR(64) NULL,commits INT NOT NULL,
        reserved_request CHAR(32) NULL,inserted_rows INT NOT NULL DEFAULT 0,activated_rows INT NOT NULL DEFAULT 0) ENGINE=InnoDB');
    $drop[]='DROP TABLE ci_resume_proof';
    $db->exec('INSERT INTO ci_resume_proof(id,stamp,commits) VALUES(1,NULL,0)');
    $db->exec("CREATE TRIGGER ci_resume_mark AFTER UPDATE ON fv_catalog_import FOR EACH ROW
        UPDATE ci_resume_proof SET
        reserved_request=IF(NEW.phase='products' AND NEW.page=1 AND NEW.expected IS NULL,NULL,reserved_request),
        stamp=IF(NEW.phase='products' AND NEW.page=1 AND NEW.expected IS NULL,@ci_resume_stamp,stamp),
        commits=commits+IF(NEW.phase='complete',1,0) WHERE id=1");
    $drop[]='DROP TRIGGER ci_resume_mark';
}

function test_receipt_schema(PDO $db,array &$drop,string $source):void{
    verify(!$db->inTransaction()&&$db->query('SELECT DATABASE()')->fetchColumn()==='finalvit_test',
        'Disposable schema only');
    $db->exec('CREATE TABLE ci_import_access (actor INT PRIMARY KEY,source_key CHAR(64) NOT NULL,active INT NOT NULL,can_clean INT NOT NULL)
        ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin');
    $drop[]='DROP TABLE ci_import_access';
    fv_cat_query($db,'INSERT INTO ci_import_access VALUES(1,?,1,0),(2,?,1,0),(3,?,1,1)',[$source,$source,$source]);
    // Logical ticks only. A shared clock also covers a worker that exits before returning a response.
    $db->exec('CREATE TABLE ci_receipt_time (id INT PRIMARY KEY,tick BIGINT NOT NULL) ENGINE=InnoDB');
    $drop[]='DROP TABLE ci_receipt_time';
    $db->exec('INSERT INTO ci_receipt_time VALUES(1,100)');
    // SHA2 returns text in the connection character set. Compare the 64 hex bytes exactly.
    $db->exec('CREATE TABLE ci_receipt_keys (request_hash VARBINARY(64) PRIMARY KEY,stamp CHAR(64) NOT NULL,
        step_no INT NOT NULL,closed INT NOT NULL,UNIQUE KEY used_step(stamp,step_no))
        ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin');
    $drop[]='DROP TABLE ci_receipt_keys';
    $db->exec('CREATE TABLE ci_import_receipts (request_id CHAR(32) PRIMARY KEY,actor INT NOT NULL,source_key CHAR(64) NOT NULL,
        run_id VARCHAR(40) NOT NULL,step_no INT NOT NULL,stamp CHAR(64) NOT NULL,old_phase VARCHAR(20) NOT NULL,
        old_page INT NOT NULL,old_parent BIGINT NOT NULL,result VARCHAR(20),next_page INT,finished_at DATETIME,
        confirmed_tick BIGINT,expires_tick BIGINT,generation INT,owner_id BIGINT,owner_session VARBINARY(36),recover_after BIGINT,
        KEY cleanup(source_key,expires_tick,request_id),
        UNIQUE KEY one_step(stamp,step_no)) ENGINE=InnoDB DEFAULT CHARSET=ascii COLLATE=ascii_bin');
    $drop[]='DROP TABLE ci_import_receipts';
    // Tie a recoverable registration to this exact start, even if a run label and data are reused.
    $db->exec("CREATE TRIGGER ci_import_reserve AFTER INSERT ON ci_import_receipts FOR EACH ROW
        BEGIN
            IF NEW.generation=0 THEN
                UPDATE ci_resume_proof SET reserved_request=NEW.request_id
                    WHERE id=1 AND stamp=NEW.stamp AND reserved_request IS NULL;
                IF ROW_COUNT()<>1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='reservation_conflict';
                END IF;
            END IF;
        END");
    $drop[]='DROP TRIGGER ci_import_reserve';
    // A pending ticket alone is never success. Record the outcome in the same transaction as the real step.
    $db->exec("CREATE TRIGGER ci_import_ack AFTER UPDATE ON fv_catalog_import FOR EACH ROW
        BEGIN
            IF @ci_receipt IS NOT NULL AND NEW.phase<>'failed' THEN
                UPDATE ci_import_receipts r JOIN ci_resume_proof p ON p.id=1 AND p.stamp=r.stamp
                JOIN ci_receipt_time t ON t.id=1
                JOIN ci_import_access a ON a.actor=r.actor AND a.source_key=r.source_key AND a.active=1
                SET r.result=NEW.phase,r.next_page=IF(NEW.phase='products',NEW.page,NULL),r.finished_at=NEW.finished_at,
                    r.confirmed_tick=t.tick,r.expires_tick=t.tick+10
                WHERE r.request_id=@ci_receipt AND r.result IS NULL AND r.old_phase=OLD.phase
                AND r.old_page=OLD.page AND r.old_parent=OLD.parent_cursor AND NEW.error_code IS NULL
                AND ((r.generation IS NULL AND @ci_owner IS NULL AND p.reserved_request IS NULL) OR
                    (r.generation>0 AND p.reserved_request=r.request_id AND r.generation=@ci_owner AND r.owner_id=CONNECTION_ID()
                    AND r.owner_session=@ci_assignment
                    AND IS_USED_LOCK(CONCAT('ci:pending:',r.request_id))=CONNECTION_ID()));
                IF ROW_COUNT()<>1 THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='receipt_mismatch';
                END IF;
                INSERT INTO ci_receipt_keys(request_hash,stamp,step_no,closed)
                    SELECT SHA2(request_id,256),stamp,step_no,NEW.phase='complete'
                    FROM ci_import_receipts WHERE request_id=@ci_receipt;
                UPDATE ci_resume_proof SET reserved_request=NULL WHERE id=1 AND reserved_request=@ci_receipt;
            END IF;
        END");
    $drop[]='DROP TRIGGER ci_import_ack';
}
