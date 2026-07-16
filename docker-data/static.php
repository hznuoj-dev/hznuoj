<?php
  /**
   * This file is created
   * by D_Star @2016.08.22
  **/
?>
<?php

  static  $DB_HOST="hznuoj-mysql";
  static  $DB_NAME="jol";
  static  $DB_USER="root";
  static  $DB_PASS="root";

  static  $DB_VJHOST="hznuoj-mysql";
  static  $DB_VJNAME="vhoj";
  static  $DB_VJUSER="root";
  static  $DB_VJPASS="root";

  static  $AI_HOST="127.0.0.1";
  static  $AI_MODEL1="codellama:13b";
  static  $AI_MODEL2="qwen2.5-coder";
  static  $AI_MODEL_VLLM="HznuojAI";

  $OJ_HOME=dirname(dirname(__FILE__));//:OJ/
  static  $OJ_NAME="HZNUOJ";
  static  $OJ_ADMIN="root@localhost";
  static  $OJ_DATA = "/var/hznuoj/data";
  static  $OJ_ONLINE=false;
  static  $OJ_LANG="en";
  static  $OJ_SIM=true;
  static  $OJ_DICT=true;
  static  $OJ_LANGMASK=979967; //1mC 2mCPP 4mPascal 8mJava 16mRuby 32mBash 1008 for security reason to mask all other language  221184
  static  $OJ_EDITE_AREA=true; //true: syntax highlighting is active
  static  $OJ_AUTO_SHARE=true; //true: One can view all AC submit if he/she has ACed it onece.
  static  $OJ_CSS="hoj.css";
  static  $OJ_SAE=false; //using sina application engine
  static  $OJ_VCODE = false; // 鏄惁寮€鍚獙璇佺爜
  static  $OJ_APPENDCODE = true; // 鏄惁寮€鍚ˉ鍏ㄤ唬鐮侊紙鐢ㄤ簬C璇█鏁欏锛?
  static  $OJ_MEMCACHE=false;
  static  $OJ_MEMSERVER="127.0.0.1";
  static  $OJ_MEMPORT=11211;
  static  $OJ_TEMPLATE="hznu";
  if(isset($_GET['tp'])) $OJ_TEMPLATE=$_GET['tp'];
  static  $OJ_LOGIN_MOD="hustoj";
  static  $OJ_RANK_LOCK_PERCENT=0.2; // 灏佹
  static  $OJ_SHOW_DIFF=false;
  static  $OJ_TEST_RUN = true;
  static $OJ_OPENID_PWD = '8a367fe87b1e406ea8e94d7d508dcf01';

  static $OJ_FORBIDDEN = false;  //姣旇禌涓€夌敤锛屾槸鍚︾姝㈠叾瀹冩棤鍏抽〉闈㈢殑璁块棶
  static $OJ_MONITOR = false; //姣旇禌涓€夌敤锛屾槸鍚︾洃鍚箍鎾?

  static $ICON_PATH = "image/hznuoj.ico";
  static $GOLD_RATE = 0.10; // 閲戠墝姣斾緥
  static $SILVER_RATE = 0.20; // 閾剁墝姣斾緥
  static $BRONZE_RATE = 0.30; // 閾滅墝姣斾緥
  static $BORDER = 500000;
  static $LOGIN_DEFUNCT = false;
  static $VIDEO_SUBMIT_TIME=10;// can see video after

  /* Email configuration */
  static $SMTP_SERVER = "smtp.exmail.qq.com";
  static $SMTP_SERVER_PORT = 25;
  static $SMTP_USER = "";
  static $SMTP_PASS = "";

  /* DeepSeek AI configuration */
  static $DEEPSEEK_API_KEY = "sk-37484f11ecfc4c2cb57e94c417f8583a";
  static $DEEPSEEK_BASE_URL = "https://api.deepseek.com";
  static $DEEPSEEK_MODEL = "deepseek-v4-flash";
  static $DEEPSEEK_MOCK = "0";
?>

